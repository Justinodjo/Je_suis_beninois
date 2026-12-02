{{-- ═══════════════════════════════════════════════════════
     BOUTIQUE — catalogue
     Route: GET /boutique → BoutiqueController@index
     Variables: $produits, $types, $type
═══════════════════════════════════════════════════════ --}}
@extends('layouts.app')

@section('title', 'Boutique — Je Suis Béninois')

@push('styles')
    @include('boutique.partials.styles')
@endpush

@php
    $icones = ['casquette' => 'fa-hat-cowboy', 'tshirt' => 'fa-shirt', 'sac' => 'fa-bag-shopping', 'porte_cle' => 'fa-key'];
@endphp

@section('content')

<section class="shop-hero">
    <div class="container">
        <h1>La boutique Je Suis Béninois</h1>
        <p>Portez fièrement le Bénin : casquettes, t-shirts, sacs et porte-clés.</p>
    </div>
</section>

<div class="shop-wrap">
    <div class="container">

        @if(session('succes'))
            <div class="shop-alert shop-alert--ok"><i class="fa-solid fa-circle-check"></i> {{ session('succes') }}</div>
        @endif
        @if(session('erreur'))
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('erreur') }}</div>
        @endif

        <div class="shop-filters">
            <a href="{{ route('boutique.index') }}" class="shop-chip {{ ! $type ? 'is-active' : '' }}">Tout</a>
            @foreach($types as $cle => $libelle)
                <a href="{{ route('boutique.index', ['type' => $cle]) }}"
                   class="shop-chip {{ $type === $cle ? 'is-active' : '' }}">{{ $libelle }}</a>
            @endforeach
        </div>

        @if($produits->isEmpty())
            <div class="shop-empty">
                <i class="fa-solid fa-bag-shopping"></i>
                <p>Aucun produit disponible pour le moment. Revenez bientôt !</p>
            </div>
        @else
            <div class="shop-grid">
                @foreach($produits as $produit)
                    @php $rupture = $produit->stockTotal() <= 0; @endphp
                    <a href="{{ route('boutique.show', $produit->slug) }}" class="shop-card">
                        <div class="shop-card-img">
                            @if($produit->image_url)
                                <img src="{{ $produit->image_url }}" alt="{{ $produit->nom }}" loading="lazy">
                            @else
                                <div class="shop-noimg"><i class="fa-solid {{ $icones[$produit->type] ?? 'fa-bag-shopping' }}"></i></div>
                            @endif
                            <span class="shop-badge">{{ $produit->type_label }}</span>
                            @if($rupture)<span class="shop-badge shop-badge--out">Rupture</span>@endif
                        </div>
                        <div class="shop-card-body">
                            <div class="shop-card-name">{{ $produit->nom }}</div>
                            <div class="shop-price">{{ number_format($produit->prix, 0, ',', ' ') }} FCFA</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

@endsection
