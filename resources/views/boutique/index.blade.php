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
                    @include('boutique.partials.card', ['produit' => $produit])
                @endforeach
            </div>
        @endif
    </div>
</div>

@endsection
