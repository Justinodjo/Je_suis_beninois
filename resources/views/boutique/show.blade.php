{{-- ═══════════════════════════════════════════════════════
     BOUTIQUE — fiche produit
     Route: GET /boutique/{slug} → BoutiqueController@show
     Variables: $produit, $similaires
═══════════════════════════════════════════════════════ --}}
@extends('layouts.app')

@section('title', $produit->nom . ' — Boutique Je Suis Béninois')

{{-- Aperçu de partage (WhatsApp, Facebook…) : photo et prix du produit --}}
@section('og_type', 'product')
@section('og_title', e($produit->nom))
@section('meta_description', e(Str::limit(strip_tags((string) $produit->description) ?: 'Boutique Je Suis Béninois', 200)))
@if($produit->image_url)
    @section('og_image', e($produit->image_url))
@endif

@push('styles')
    @include('boutique.partials.styles')
@endpush

@php
    $premiereDispo = $produit->variantes->first(fn ($v) => $v->stock > 0);
    $tout_en_rupture = $premiereDispo === null;
@endphp

@section('content')

<div class="shop-wrap">
    <div class="container">

        <p style="font-size:.8rem;color:var(--gris-t);margin-bottom:20px;">
            <a href="{{ route('boutique.index') }}" style="color:var(--vert);font-weight:600;">Boutique</a>
            &nbsp;/&nbsp; {{ $produit->type_label }}
        </p>

        @if(session('erreur'))
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('erreur') }}</div>
        @endif
        @if($errors->any())
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}</div>
        @endif

        <div class="shop-detail">
            <div class="shop-detail-img">
                @if($produit->image_url)
                    <img src="{{ $produit->image_url }}" alt="{{ $produit->nom }}">
                @else
                    <div class="shop-noimg"><i class="fa-solid fa-bag-shopping"></i></div>
                @endif
            </div>

            <div>
                <div class="shop-detail-type">{{ $produit->type_label }}</div>
                <h1>{{ $produit->nom }}</h1>
                <span class="shop-price">{{ number_format($produit->prix, 0, ',', ' ') }} FCFA</span>

                @if($produit->description)
                    <p class="shop-desc">{!! nl2br(e($produit->description)) !!}</p>
                @endif

                @if($tout_en_rupture)
                    <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> Ce produit est actuellement en rupture de stock.</div>
                @else
                    <form method="POST" action="{{ route('panier.ajouter') }}" data-turbo="false">
                        @csrf

                        <span class="shop-label">Choisissez votre option</span>
                        <div class="shop-variants">
                            @foreach($produit->variantes as $v)
                                <label class="shop-variant">
                                    <input type="radio" name="variante_id" value="{{ $v->id }}"
                                           {{ $v->stock <= 0 ? 'disabled' : '' }}
                                           {{ $premiereDispo && $v->id === $premiereDispo->id ? 'checked' : '' }}>
                                    <span>{{ $v->libelle }}@if($v->stock > 0 && $v->stock <= 3) · plus que {{ $v->stock }}@endif</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="shop-qty">
                            <label class="shop-label" for="quantite" style="margin:0;">Quantité</label>
                            <input type="number" id="quantite" name="quantite" min="1" max="10" value="1">
                        </div>

                        <button type="submit" class="shop-btn">
                            <i class="fa-solid fa-bag-shopping"></i> Ajouter au panier
                        </button>
                    </form>
                @endif

                <p class="shop-secure" style="text-align:left;">
                    <i class="fa-solid fa-lock"></i> Paiement sécurisé par Mobile Money (MTN, Moov).
                </p>
            </div>
        </div>

        @if($similaires->isNotEmpty())
            <h2 class="shop-section-title">Dans la même catégorie</h2>
            <div class="shop-grid">
                @foreach($similaires as $s)
                    <a href="{{ route('boutique.show', $s->slug) }}" class="shop-card">
                        <div class="shop-card-img">
                            @if($s->image_url)
                                <img src="{{ $s->image_url }}" alt="{{ $s->nom }}" loading="lazy">
                            @else
                                <div class="shop-noimg"><i class="fa-solid fa-bag-shopping"></i></div>
                            @endif
                            <span class="shop-badge">{{ $s->type_label }}</span>
                        </div>
                        <div class="shop-card-body">
                            <div class="shop-card-name">{{ $s->nom }}</div>
                            <div class="shop-price">{{ number_format($s->prix, 0, ',', ' ') }} FCFA</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

@endsection
