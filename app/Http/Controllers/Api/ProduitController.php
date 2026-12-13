<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produit;
use App\Models\ProduitImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Gestion des produits — réservé à l'admin (groupe auth:api + role:admin dans routes/api.php).
 */
class ProduitController extends Controller
{
    /** Nombre maximum de photos supplémentaires par produit (en plus de la photo principale). */
    private const MAX_PHOTOS_SUPPLEMENTAIRES = 8;

    public function index()
    {
        return response()->json(
            Produit::with(['variantes', 'images'])->orderBy('ordre')->orderByDesc('id')->get()
        );
    }

    public function store(Request $request)
    {
        [$data, $variantes, $aSupprimer] = $this->valider($request, creation: true);

        $data['image']  = $request->file('image')->store('produits', 'public');
        $data['slug']   = $this->slugUnique($data['nom']);
        $data['statut'] = $data['statut'] ?? 'actif';
        $data['ordre']  = $data['ordre'] ?? 0;

        $produit = DB::transaction(function () use ($data, $variantes) {
            $produit = Produit::create($data);
            $this->synchroniserVariantes($produit, $variantes);
            return $produit;
        });

        $this->gererPhotos($request, $produit, $aSupprimer);

        return response()->json($produit->load(['variantes', 'images']), 201);
    }

    /** Mise à jour en POST (multipart/form-data : PHP ne lit pas ce format en PUT). */
    public function update(Request $request, Produit $produit)
    {
        [$data, $variantes, $aSupprimer] = $this->valider($request, creation: false, produit: $produit);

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

        $this->gererPhotos($request, $produit, $aSupprimer);

        return response()->json($produit->fresh(['variantes', 'images']));
    }

    public function destroy(Produit $produit)
    {
        foreach ($produit->images as $photo) {
            Storage::disk('public')->delete($photo->chemin);
        }

        if ($produit->image) {
            Storage::disk('public')->delete($produit->image);
        }

        $produit->delete();   // variantes et photos supplémentaires supprimées en cascade ; les commandes gardent le nom du produit

        return response()->json(['message' => 'Produit supprimé.']);
    }

    private function valider(Request $request, bool $creation, ?Produit $produit = null): array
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
            'images'              => 'nullable|array|max:' . self::MAX_PHOTOS_SUPPLEMENTAIRES,
            'images.*'            => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'images_supprimees'   => 'nullable|json',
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

        // Photos supplémentaires à retirer (identifiants), et contrôle du total
        $aSupprimer = array_values(array_unique(array_map('intval', json_decode($data['images_supprimees'] ?? '[]', true) ?: [])));
        unset($data['images'], $data['images_supprimees']);

        $existantes = $produit ? $produit->images()->whereNotIn('id', $aSupprimer)->count() : 0;
        $nouvelles  = count($request->file('images', []));

        if ($existantes + $nouvelles > self::MAX_PHOTOS_SUPPLEMENTAIRES) {
            throw ValidationException::withMessages([
                'images' => 'Un produit peut avoir au plus ' . self::MAX_PHOTOS_SUPPLEMENTAIRES . ' photos supplémentaires (en plus de la photo principale).',
            ]);
        }

        return [$data, $variantes, $aSupprimer];
    }

    /** Supprime les photos retirées, puis enregistre les nouvelles (à la suite des existantes). */
    private function gererPhotos(Request $request, Produit $produit, array $aSupprimer): void
    {
        if ($aSupprimer) {
            $produit->images()->whereIn('id', $aSupprimer)->get()->each(function (ProduitImage $photo) {
                Storage::disk('public')->delete($photo->chemin);
                $photo->delete();
            });
        }

        $ordre = (int) $produit->images()->max('ordre');

        foreach ($request->file('images', []) as $fichier) {
            $produit->images()->create([
                'chemin' => $fichier->store('produits', 'public'),
                'ordre'  => ++$ordre,
            ]);
        }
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
