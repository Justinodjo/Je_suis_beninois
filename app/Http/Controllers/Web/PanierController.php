<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Panier;
use DomainException;
use Illuminate\Http\Request;

class PanierController extends Controller
{
    public function index(Panier $panier)
    {
        $lignes     = $panier->lignes();
        $sousTotal  = (int) collect($lignes)->sum('total');
        $frais      = $lignes ? (int) config('boutique.frais_livraison') : 0;

        return view('boutique.panier', compact('lignes', 'sousTotal', 'frais'));
    }

    public function ajouter(Request $request, Panier $panier)
    {
        $data = $request->validate([
            'variante_id' => 'required|integer|exists:variantes,id',
            'quantite'    => 'required|integer|min:1|max:10',
        ]);

        try {
            $panier->ajouter((int) $data['variante_id'], (int) $data['quantite']);
        } catch (DomainException $e) {
            return back()->with('erreur', $e->getMessage());
        }

        return redirect()->route('panier.index')->with('succes', 'Produit ajouté au panier.');
    }

    public function modifier(Request $request, Panier $panier)
    {
        $data = $request->validate([
            'variante_id' => 'required|integer',
            'quantite'    => 'required|integer|min:0|max:10',
        ]);

        $panier->modifier((int) $data['variante_id'], (int) $data['quantite']);

        return redirect()->route('panier.index');
    }

    public function retirer(Request $request, Panier $panier)
    {
        $data = $request->validate(['variante_id' => 'required|integer']);

        $panier->retirer((int) $data['variante_id']);

        return redirect()->route('panier.index')->with('succes', 'Produit retiré du panier.');
    }
}
