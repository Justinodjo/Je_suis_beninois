<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Services\FedaPayService;
use App\Support\Panier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommandeController extends Controller
{
    /** Formulaire de commande (coordonnées + récapitulatif). */
    public function create(Panier $panier)
    {
        $lignes = $panier->lignes();

        if (! $lignes) {
            return redirect()->route('boutique.index')->with('erreur', 'Votre panier est vide.');
        }

        $sousTotal = (int) collect($lignes)->sum('total');
        $frais     = (int) config('boutique.frais_livraison');

        return view('boutique.commande', compact('lignes', 'sousTotal', 'frais'));
    }

    /** Crée la commande, puis envoie le client sur la page de paiement FedaPay. */
    public function store(Request $request, Panier $panier, FedaPayService $fedapay)
    {
        $data = $request->validate([
            'nom_client' => 'required|string|max:120',
            'telephone'  => ['required', 'string', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'email'      => 'required|email|max:150',
            'ville'      => 'required|string|max:80',
            'adresse'    => 'required|string|max:500',
            'note'       => 'nullable|string|max:500',
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide.',
        ]);

        $lignes = $panier->lignes();

        if (! $lignes) {
            return redirect()->route('boutique.index')->with('erreur', 'Votre panier est vide.');
        }

        foreach ($lignes as $ligne) {
            if (! $ligne['stock_ok']) {
                return back()->withInput()->with(
                    'erreur',
                    "Stock insuffisant pour « {$ligne['produit']->nom} » ({$ligne['variante']->libelle}). Modifiez votre panier."
                );
            }
        }

        $commande = DB::transaction(function () use ($data, $lignes) {
            $sousTotal = (int) collect($lignes)->sum('total');
            $frais     = (int) config('boutique.frais_livraison');

            $commande = Commande::create($data + [
                'numero'          => Commande::genererNumero(),
                'sous_total'      => $sousTotal,
                'frais_livraison' => $frais,
                'total'           => $sousTotal + $frais,
                'statut'          => 'en_attente',
            ]);

            foreach ($lignes as $ligne) {
                $commande->lignes()->create([
                    'variante_id'      => $ligne['variante']->id,
                    'produit_nom'      => $ligne['produit']->nom,
                    'libelle_variante' => $ligne['variante']->libelle,
                    'prix_unitaire'    => $ligne['prix'],
                    'quantite'         => $ligne['quantite'],
                    'total'            => $ligne['total'],
                ]);
            }

            return $commande;
        });

        $panier->vider();

        try {
            $url = $fedapay->creerPaiement($commande);
        } catch (\Throwable $e) {
            Log::error('FedaPay : création du paiement impossible', [
                'commande' => $commande->numero,
                'erreur'   => $e->getMessage(),
            ]);

            return redirect()->route('commande.retour', $commande->numero)
                ->with('erreur', 'Le paiement n’a pas pu être lancé. Vous pouvez réessayer ci-dessous.');
        }

        return redirect()->away($url);
    }

    /**
     * Page de retour après paiement (callback_url de FedaPay).
     * On ne se fie PAS aux paramètres de l'URL : on relit le statut chez FedaPay.
     */
    public function retour(string $numero, FedaPayService $fedapay)
    {
        $commande = Commande::with('lignes')->where('numero', $numero)->firstOrFail();

        if ($commande->statut === 'en_attente' && $commande->fedapay_transaction_id) {
            try {
                $statut = $fedapay->statutTransaction($commande->fedapay_transaction_id);

                if (FedaPayService::estPaye($statut)) {
                    $commande->marquerPayee();
                } elseif ($statut === 'declined') {
                    $commande->update(['statut' => 'echouee']);
                } elseif ($statut === 'canceled') {
                    $commande->update(['statut' => 'annulee']);
                }
            } catch (\Throwable $e) {
                Log::warning('FedaPay : statut illisible au retour', [
                    'commande' => $commande->numero,
                    'erreur'   => $e->getMessage(),
                ]);
            }

            $commande->refresh()->load('lignes');
        }

        return view('boutique.retour', compact('commande'));
    }

    /**
     * Relance un paiement pour une commande non payée.
     * Si une transaction FedaPay existe déjà, on la vérifie d'abord : on ne doit jamais
     * créer une 2e transaction alors que la 1re pourrait encore être payée par le client.
     */
    public function payer(string $numero, FedaPayService $fedapay)
    {
        $commande = Commande::where('numero', $numero)->firstOrFail();

        if (! in_array($commande->statut, ['en_attente', 'echouee', 'annulee'], true)) {
            return redirect()->route('commande.retour', $commande->numero);
        }

        try {
            if ($commande->fedapay_transaction_id) {
                $statut = $fedapay->statutTransaction($commande->fedapay_transaction_id);

                if (FedaPayService::estPaye($statut)) {
                    $commande->marquerPayee();
                    return redirect()->route('commande.retour', $commande->numero);
                }

                if ($statut === 'pending') {
                    // Même transaction, nouveau lien : un éventuel paiement tardif reste rattaché à la commande.
                    $commande->update(['statut' => 'en_attente']);
                    return redirect()->away($fedapay->lienPourTransaction($commande->fedapay_transaction_id));
                }
            }

            // Transaction absente, refusée ou annulée : on peut en créer une nouvelle sans risque.
            $commande->update(['statut' => 'en_attente']);
            $url = $fedapay->creerPaiement($commande);
        } catch (\Throwable $e) {
            Log::error('FedaPay : relance du paiement impossible', [
                'commande' => $commande->numero,
                'erreur'   => $e->getMessage(),
            ]);

            return redirect()->route('commande.retour', $commande->numero)
                ->with('erreur', 'Le paiement n’a pas pu être relancé. Réessayez dans un instant.');
        }

        return redirect()->away($url);
    }
}
