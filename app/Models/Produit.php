<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produit extends Model
{
    protected $fillable = ['nom', 'slug', 'type', 'description', 'prix', 'image', 'statut', 'ordre'];

    protected $casts = ['prix' => 'integer', 'ordre' => 'integer'];

    protected $appends = ['image_url', 'type_label', 'galerie'];

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class)->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProduitImage::class)->orderBy('ordre')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    /**
     * Toutes les photos du produit : la principale d'abord, puis les supplémentaires.
     * Charger la relation `images` (with('images')) pour éviter une requête par produit.
     *
     * @return array<int,string>
     */
    public function getGalerieAttribute(): array
    {
        $urls = [];

        if ($this->image) {
            $urls[] = asset('storage/' . $this->image);
        }

        foreach ($this->images as $img) {
            $urls[] = $img->url;
        }

        return $urls;
    }

    public function getTypeLabelAttribute(): string
    {
        return config('boutique.types')[$this->type] ?? $this->type;
    }

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('statut', 'actif');
    }

    /** Stock total toutes variantes confondues (nécessite la relation chargée pour éviter une requête). */
    public function stockTotal(): int
    {
        return (int) $this->variantes->sum('stock');
    }
}
