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

        if ($data['statut'] === 'payee') {
            // Passe par marquerPayee() pour décompter le stock (utile si un paiement est confirmé à la main).
            $commande->marquerPayee();
        } else {
            $commande->update(['statut' => $data['statut']]);
        }

        return response()->json($commande->fresh('lignes'));
    }
}
