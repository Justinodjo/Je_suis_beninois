{{-- ═══════════════════════════════════════════════════════
     BOUTIQUE — panier
     Route: GET /panier → PanierController@index
     Variables: $lignes, $sousTotal, $frais
═══════════════════════════════════════════════════════ --}}
@extends('layouts.app')

@section('title', 'Mon panier — Je Suis Béninois')

@push('styles')
    @include('boutique.partials.styles')
@endpush

@php
    $total = $sousTotal + $frais;
    $problemeStock = collect($lignes)->contains(fn ($l) => ! $l['stock_ok']);
@endphp

@section('content')

<section class="shop-hero">
    <div class="container"><h1>Mon panier</h1></div>
</section>

<div class="shop-wrap">
    <div class="container">

        @if(session('succes'))
            <div class="shop-alert shop-alert--ok"><i class="fa-solid fa-circle-check"></i> {{ session('succes') }}</div>
        @endif
        @if(session('erreur'))
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('erreur') }}</div>
        @endif

        @if(empty($lignes))
            <div class="shop-box shop-empty">
                <i class="fa-solid fa-bag-shopping"></i>
                <p style="margin-bottom:18px;">Votre panier est vide.</p>
                <a href="{{ route('boutique.index') }}" class="shop-btn shop-btn--inline">Découvrir la boutique</a>
            </div>
        @else
            <div class="shop-layout">

                <div class="shop-box">
                    <h2>Articles ({{ collect($lignes)->sum('quantite') }})</h2>

                    @foreach($lignes as $ligne)
                        @php $p = $ligne['produit']; $v = $ligne['variante']; @endphp
                        <div class="cart-line">
                            <a href="{{ route('boutique.show', $p->slug) }}" class="cart-thumb">
                                @if($p->image_url)<img src="{{ $p->image_url }}" alt="{{ $p->nom }}">@endif
                            </a>

                            <div class="cart-info">
                                <div class="cart-name">{{ $p->nom }}</div>
                                <div class="cart-sub">{{ $v->libelle }} · {{ number_format($ligne['prix'], 0, ',', ' ') }} FCFA</div>

                                @unless($ligne['stock_ok'])
                                    <div class="cart-warn">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                        Stock insuffisant : il en reste {{ $v->stock }}. Réduisez la quantité.
                                    </div>
                                @endunless

                                <div class="cart-actions">
                                    <form method="POST" action="{{ route('panier.modifier') }}" data-turbo="false">
                                        @csrf
                                        <input type="hidden" name="variante_id" value="{{ $v->id }}">
                                        <select name="quantite" onchange="this.form.submit()" aria-label="Quantité">
                                            @for($q = 1; $q <= 10; $q++)
                                                <option value="{{ $q }}" {{ $q === $ligne['quantite'] ? 'selected' : '' }}>{{ $q }}</option>
                                            @endfor
                                        </select>
                                    </form>

                                    <form method="POST" action="{{ route('panier.retirer') }}" data-turbo="false">
                                        @csrf
                                        <input type="hidden" name="variante_id" value="{{ $v->id }}">
                                        <button type="submit" class="cart-link-btn"><i class="fa-solid fa-trash"></i> Retirer</button>
                                    </form>
                                </div>
                            </div>

                            <div class="cart-total-line">{{ number_format($ligne['total'], 0, ',', ' ') }} FCFA</div>
                        </div>
                    @endforeach
                </div>

                <aside class="shop-box shop-summary">
                    <h2>Récapitulatif</h2>
                    <div class="sum-row"><span>Sous-total</span><span>{{ number_format($sousTotal, 0, ',', ' ') }} FCFA</span></div>
                    <div class="sum-row">
                        <span>Livraison</span>
                        <span>{{ $frais > 0 ? number_format($frais, 0, ',', ' ') . ' FCFA' : 'Offerte' }}</span>
                    </div>
                    <div class="sum-row sum-row--total"><span>Total</span><span>{{ number_format($total, 0, ',', ' ') }} FCFA</span></div>

                    <div style="margin-top:18px;">
                        @if($problemeStock)
                            <button class="shop-btn" disabled>Corrigez les quantités pour continuer</button>
                        @else
                            <a href="{{ route('commande.create') }}" class="shop-btn">
                                Commander <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        @endif
                        <a href="{{ route('boutique.index') }}" class="shop-btn shop-btn--ghost" style="margin-top:10px;">
                            Continuer mes achats
                        </a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</div>

@endsection
