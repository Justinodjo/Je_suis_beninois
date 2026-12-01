<?php

namespace App\Support;

use App\Models\Variante;
use DomainException;

/**
 * Panier stocké en session : [variante_id => quantité].
 * Les prix et les stocks sont TOUJOURS relus en base, jamais depuis le navigateur.
 */
class Panier
{
    private const CLE = 'panier';
    private const MAX_PAR_LIGNE = 10;

    /** @return array<int,int> */
    public function items(): array
    {
        return session(self::CLE, []);
    }

    public function count(): int
    {
        return (int) array_sum($this->items());
    }

    public function ajouter(int $varianteId, int $quantite): void
    {
        $variante = Variante::with('produit')->find($varianteId);

        if (! $variante || ! $variante->produit || $variante->produit->statut !== 'actif') {
            throw new DomainException('Ce produit n’est plus disponible.');
        }

        $items = $this->items();
        $nouvelle = ($items[$varianteId] ?? 0) + max(1, $quantite);
        $nouvelle = min($nouvelle, self::MAX_PAR_LIGNE, $variante->stock);

        if ($nouvelle < 1) {
            throw new DomainException('Ce produit est en rupture de stock.');
        }

        $items[$varianteId] = $nouvelle;
        session([self::CLE => $items]);
    }

    public function modifier(int $varianteId, int $quantite): void
    {
        $items = $this->items();

        if (! isset($items[$varianteId])) {
            return;
        }

        if ($quantite < 1) {
            unset($items[$varianteId]);
        } else {
            $stock = (int) Variante::whereKey($varianteId)->value('stock');
            $items[$varianteId] = max(1, min($quantite, self::MAX_PAR_LIGNE, max($stock, 1)));
        }

        session([self::CLE => $items]);
    }

    public function retirer(int $varianteId): void
    {
        $items = $this->items();
        unset($items[$varianteId]);
        session([self::CLE => $items]);
    }

    public function vider(): void
    {
        session()->forget(self::CLE);
    }

    /**
     * Lignes détaillées du panier (les produits supprimés ou désactivés sont ignorés).
     *
     * @return array<int,array{variante:Variante,produit:\App\Models\Produit,quantite:int,prix:int,total:int,stock_ok:bool}>
     */
    public function lignes(): array
    {
        $items = $this->items();

        if (! $items) {
            return [];
        }

        $variantes = Variante::with('produit')->whereIn('id', array_keys($items))->get()->keyBy('id');
        $lignes = [];

        foreach ($items as $id => $quantite) {
            $variante = $variantes->get($id);

            if (! $variante || ! $variante->produit || $variante->produit->statut !== 'actif') {
                continue;
            }

            $quantite = (int) $quantite;
            $lignes[] = [
                'variante' => $variante,
                'produit'  => $variante->produit,
                'quantite' => $quantite,
                'prix'     => $variante->produit->prix,
                'total'    => $variante->produit->prix * $quantite,
                'stock_ok' => $quantite <= $variante->stock,
            ];
        }

        return $lignes;
    }

    public function sousTotal(): int
    {
        return (int) collect($this->lignes())->sum('total');
    }
}
