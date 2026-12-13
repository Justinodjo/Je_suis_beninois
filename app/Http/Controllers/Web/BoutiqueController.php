<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Produit;
use Illuminate\Http\Request;

class BoutiqueController extends Controller
{
    public function index(Request $request)
    {
        $types = config('boutique.types');
        $type  = $request->query('type');

        $produits = Produit::actifs()
            ->with(['variantes', 'images'])
            ->when($type && isset($types[$type]), fn ($q) => $q->where('type', $type))
            ->orderBy('ordre')->orderByDesc('id')
            ->get();

        return view('boutique.index', compact('produits', 'types', 'type'));
    }

    public function show(Produit $produit)
    {
        abort_unless($produit->statut === 'actif', 404);

        $produit->load(['variantes', 'images']);

        $similaires = Produit::actifs()->with(['variantes', 'images'])
            ->where('type', $produit->type)
            ->whereKeyNot($produit->id)
            ->orderBy('ordre')->limit(4)->get();

        return view('boutique.show', compact('produit', 'similaires'));
    }
}
