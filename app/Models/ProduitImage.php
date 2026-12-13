<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduitImage extends Model
{
    protected $fillable = ['produit_id', 'chemin', 'ordre'];

    protected $appends = ['url'];

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->chemin);
    }
}
