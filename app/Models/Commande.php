<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Commande extends Model
{
    protected $fillable = [
        'numero', 'nom_client', 'telephone', 'email', 'ville', 'adresse', 'note',
        'sous_total', 'frais_livraison', 'total', 'statut',
        'fedapay_transaction_id', 'paye_le', 'note_interne',
    ];

    protected $casts = [
        'sous_total'      => 'integer',
        'frais_livraison' => 'integer',
        'total'           => 'integer',
        'paye_le'         => 'datetime',
    ];

    protected $appends = ['statut_label'];

    public function lignes(): HasMany
    {
        return $this->hasMany(CommandeLigne::class);
    }

    public function getStatutLabelAttribute(): string
    {
        return config('boutique.statuts')[$this->statut] ?? $this->statut;
    }

    /** Numéro lisible et non devinable : JSB-XXXXXXXX */
    public static function genererNumero(): string
    {
        do {
            $numero = 'JSB-' . Str::upper(Str::random(8));
        } while (static::where('numero', $numero)->exists());

        return $numero;
    }

    /**
     * Passe la commande en « payée » et décompte le stock.
     * Idempotent : un webhook reçu deux fois (ou le retour client + le webhook) n'a d'effet qu'une fois.
     * Retourne true si c'est ce appel qui a réalisé le passage en « payée ».
     */
    public function marquerPayee(): bool
    {
        return DB::transaction(function () {
            $commande = static::whereKey($this->id)->lockForUpdate()->first();

            if (in_array($commande->statut, ['payee', 'expediee', 'livree'], true)) {
                return false;
            }

            $stockInsuffisant = false;

            foreach ($commande->lignes as $ligne) {
                if (! $ligne->variante_id) {
                    continue;
                }

                $variante = Variante::whereKey($ligne->variante_id)->lockForUpdate()->first();
                if (! $variante) {
                    continue;
                }

                if ($variante->stock < $ligne->quantite) {
                    $stockInsuffisant = true;
                }

                $variante->update(['stock' => max(0, $variante->stock - $ligne->quantite)]);
            }

            $commande->update([
                'statut'       => 'payee',
                'paye_le'      => now(),
                'note_interne' => $stockInsuffisant
                    ? trim(($commande->note_interne ? $commande->note_interne . "\n" : '') . 'Stock insuffisant au moment du paiement : à vérifier.')
                    : $commande->note_interne,
            ]);

            $this->setRawAttributes($commande->fresh()->getAttributes(), true);

            return true;
        });
    }
}
