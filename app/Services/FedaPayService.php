<?php

namespace App\Services;

use App\Models\Commande;
use FedaPay\FedaPay;
use FedaPay\Transaction;

/**
 * Paiement Mobile Money (MTN, Moov) via FedaPay.
 * Nécessite : composer require fedapay/fedapay-php
 */
class FedaPayService
{
    public function __construct()
    {
        FedaPay::setApiKey((string) config('boutique.fedapay.secret_key'));
        FedaPay::setEnvironment((string) config('boutique.fedapay.environment', 'sandbox'));
    }

    /** Crée la transaction FedaPay et retourne l'URL de la page de paiement. */
    public function creerPaiement(Commande $commande): string
    {
        [$prenom, $nom] = $this->separerNom($commande->nom_client);

        $transaction = Transaction::create([
            'description'  => "Commande {$commande->numero} - Je Suis Béninois",
            'amount'       => $commande->total,
            'currency'     => ['iso' => 'XOF'],
            'callback_url' => route('commande.retour', $commande->numero),
            'customer'     => [
                'firstname'    => $prenom,
                'lastname'     => $nom,
                'email'        => $commande->email,
                'phone_number' => [
                    'number'  => $this->normaliserTelephone($commande->telephone),
                    'country' => 'bj',
                ],
            ],
        ]);

        $commande->update(['fedapay_transaction_id' => (string) $transaction->id]);

        return $transaction->generateToken()->url;
    }

    /** Nouveau lien de paiement pour une transaction FedaPay déjà créée et encore en attente. */
    public function lienPourTransaction(string $transactionId): string
    {
        return Transaction::retrieve($transactionId)->generateToken()->url;
    }

    /** Statut réel de la transaction, lu directement chez FedaPay (source de vérité). */
    public function statutTransaction(string $transactionId): string
    {
        return (string) Transaction::retrieve($transactionId)->status;
    }

    /** Statuts FedaPay qui signifient « argent reçu ». */
    public static function estPaye(string $statut): bool
    {
        return in_array($statut, ['approved', 'transferred'], true);
    }

    private function separerNom(string $nomComplet): array
    {
        $parts = preg_split('/\s+/', trim($nomComplet), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }

    private function normaliserTelephone(string $telephone): string
    {
        $chiffres = preg_replace('/\D+/', '', $telephone);
        $chiffres = preg_replace('/^(00)?229/', '', $chiffres);

        return '+229' . $chiffres;
    }
}
