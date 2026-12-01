<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variante extends Model
{
    protected $fillable = ['produit_id', 'taille', 'couleur', 'stock'];

    protected $casts = ['stock' => 'integer'];

    protected $appends = ['libelle'];

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function getLibelleAttribute(): string
    {
        $parts = array_filter([$this->taille, $this->couleur]);

        return $parts ? implode(' · ', $parts) : 'Modèle unique';
    }
}
