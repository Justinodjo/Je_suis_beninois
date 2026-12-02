<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Suivi des commandes — réservé à l'admin.
 */
class CommandeAdminController extends Controller
{
    public function index()
    {
        return response()->json(
            Commande::with('lignes')->latest()->limit(300)->get()
        );
    }

    public function update(Request $request, Commande $commande)
    {
        $data = $request->validate([
            'statut' => ['required', Rule::in(array_keys(config('boutique.statuts')))],
        ]);

        $dejaPayee = in_array($commande->statut, ['payee', 'expediee', 'livree'], true);

        if ($data['statut'] === 'payee' && ! $dejaPayee) {
            // Passe par marquerPayee() pour décompter le stock (paiement confirmé à la main).
            $commande->marquerPayee();
        } else {
            $commande->update(['statut' => $data['statut']]);
        }

        return response()->json($commande->fresh('lignes'));
    }
}
