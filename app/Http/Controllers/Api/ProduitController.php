<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gestion des produits — réservé à l'admin (groupe auth:api + role:admin dans routes/api.php).
 */
class ProduitController extends Controller
{
    public function index()
    {
        return response()->json(
            Produit::with('variantes')->orderBy('ordre')->orderByDesc('id')->get()
        );
    }

    public function store(Request $request)
    {
        [$data, $variantes] = $this->valider($request, creation: true);

        $data['image']  = $request->file('image')->store('produits', 'public');
        $data['slug']   = $this->slugUnique($data['nom']);
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['ordre']  = $data['ordre'] ?? 0;

        $produit = DB::transaction(function () use ($data, $variantes) {
            $produit = Produit::create($data);
            $this->synchroniserVariantes($produit, $variantes);
            return $produit;
        });

        return response()->json($produit->load('variantes'), 201);
    }

    /** Mise à jour en POST (multipart/form-data : PHP ne lit pas ce format en PUT). */
    public function update(Request $request, Produit $produit)
    {
        [$data, $variantes] = $this->valider($request, creation: false);

        if ($request->hasFile('image')) {
            if ($produit->image) {
                Storage::disk('public')->delete($produit->image);
            }
            $data['image'] = $request->file('image')->store('produits', 'public');
        } else {
            unset($data['image']);
        }

        DB::transaction(function () use ($produit, $data, $variantes) {
            $produit->update($data);   // le slug reste stable : les liens existants continuent de fonctionner
            $this->synchroniserVariantes($produit, $variantes);
        });

        return response()->json($produit->fresh('variantes'));
    }

    public function destroy(Produit $produit)
    {
        if ($produit->image) {
            Storage::disk('public')->delete($produit->image);
        }

        $produit->delete();   // variantes supprimées en cascade ; les commandes gardent le nom du produit

        return response()->json(['message' => 'Produit supprimé.']);
    }

    private function valider(Request $request, bool $creation): array
    {
        $data = $request->validate([
            'nom'         => 'required|string|max:150',
            'type'        => ['required', Rule::in(array_keys(config('boutique.types')))],
            'prix'        => 'required|integer|min:0|max:10000000',
            'description' => 'nullable|string|max:3000',
            'image'       => [$creation ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'statut'      => 'nullable|in:actif,inactif',
            'ordre'       => 'nullable|integer|min:0',
            'variantes'   => 'required|json',
        ]);

        $variantes = json_decode($data['variantes'], true);
        unset($data['variantes']);

        Validator::make(['variantes' => $variantes], [
            'variantes'           => 'required|array|min:1|max:40',
            'variantes.*.id'      => 'nullable|integer',
            'variantes.*.taille'  => 'nullable|string|max:20',
            'variantes.*.couleur' => 'nullable|string|max:30',
            'variantes.*.stock'   => 'required|integer|min:0|max:100000',
        ])->validate();

        return [$data, $variantes];
    }

    private function synchroniserVariantes(Produit $produit, array $variantes): void
    {
        $gardees = [];

        foreach ($variantes as $v) {
            $attributs = [
                'taille'  => $this->nettoyer($v['taille'] ?? null),
                'couleur' => $this->nettoyer($v['couleur'] ?? null),
                'stock'   => (int) $v['stock'],
            ];

            $existante = ! empty($v['id']) ? $produit->variantes()->whereKey($v['id'])->first() : null;

            if ($existante) {
                $existante->update($attributs);
                $gardees[] = $existante->id;
            } else {
                $gardees[] = $produit->variantes()->create($attributs)->id;
            }
        }

        $produit->variantes()->whereNotIn('id', $gardees)->delete();
    }

    private function nettoyer(?string $valeur): ?string
    {
        $valeur = trim((string) $valeur);

        return $valeur === '' ? null : $valeur;
    }

    private function slugUnique(string $nom): string
    {
        $base = Str::slug($nom) ?: 'produit';
        $slug = $base;
        $i = 2;

        while (Produit::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
