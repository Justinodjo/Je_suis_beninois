{{-- ═══════════════════════════════════════════════════════
     BOUTIQUE — validation de la commande
     Route: GET /commande → CommandeController@create
     Variables: $lignes, $sousTotal, $frais
═══════════════════════════════════════════════════════ --}}
@extends('layouts.app')

@section('title', 'Finaliser ma commande — Je Suis Béninois')

@push('styles')
    @include('boutique.partials.styles')
@endpush

@section('content')

<section class="shop-hero">
    <div class="container"><h1>Finaliser ma commande</h1></div>
</section>

<div class="shop-wrap">
    <div class="container">

        @if(session('erreur'))
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('erreur') }}</div>
        @endif

        {{-- data-turbo="false" : indispensable, car on est redirigé vers le site de paiement (hors de notre domaine) --}}
        <form method="POST" action="{{ route('commande.store') }}" data-turbo="false" class="shop-layout">
            @csrf

            <div class="shop-box">
                <h2>Vos coordonnées</h2>

                <div class="shop-field">
                    <label for="nom_client">Nom complet *</label>
                    <input type="text" id="nom_client" name="nom_client" value="{{ old('nom_client') }}" required maxlength="120" autocomplete="name">
                    @error('nom_client')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="shop-row-2">
                    <div class="shop-field">
                        <label for="telephone">Téléphone Mobile Money *</label>
                        <input type="tel" id="telephone" name="telephone" value="{{ old('telephone') }}" required
                               placeholder="Ex. : 01 97 00 00 00" autocomplete="tel">
                        @error('telephone')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="shop-field">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="votre@email.com" autocomplete="email">
                        @error('email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="shop-field">
                    <label for="ville">Ville *</label>
                    <input type="text" id="ville" name="ville" value="{{ old('ville') }}" required maxlength="80" placeholder="Cotonou, Porto-Novo, Abomey-Calavi…">
                    @error('ville')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="shop-field">
                    <label for="adresse">Adresse de livraison *</label>
                    <textarea id="adresse" name="adresse" rows="3" required maxlength="500"
                              placeholder="Quartier, rue, point de repère…">{{ old('adresse') }}</textarea>
                    @error('adresse')<div class="err">{{ $message }}</div>@enderror
                </div>

                <div class="shop-field" style="margin-bottom:0;">
                    <label for="note">Précision pour la livraison (facultatif)</label>
                    <textarea id="note" name="note" rows="2" maxlength="500">{{ old('note') }}</textarea>
                </div>
            </div>

            <aside class="shop-box shop-summary">
                <h2>Votre commande</h2>

                @foreach($lignes as $ligne)
                    <div class="sum-row">
                        <span>{{ $ligne['quantite'] }} × {{ $ligne['produit']->nom }}<br>
                            <small style="color:var(--gris-t);">{{ $ligne['variante']->libelle }}</small></span>
                        <span>{{ number_format($ligne['total'], 0, ',', ' ') }} FCFA</span>
                    </div>
                @endforeach

                <div class="sum-row" style="margin-top:6px;"><span>Sous-total</span><span>{{ number_format($sousTotal, 0, ',', ' ') }} FCFA</span></div>
                <div class="sum-row">
                    <span>Livraison</span>
                    <span>{{ $frais > 0 ? number_format($frais, 0, ',', ' ') . ' FCFA' : 'Offerte' }}</span>
                </div>
                <div class="sum-row sum-row--total"><span>Total</span><span>{{ number_format($sousTotal + $frais, 0, ',', ' ') }} FCFA</span></div>

                <button type="submit" class="shop-btn" style="margin-top:18px;">
                    <i class="fa-solid fa-mobile-screen-button"></i> Payer avec Mobile Money
                </button>

                <p class="shop-secure">
                    <i class="fa-solid fa-lock"></i> Vous serez redirigé vers la page de paiement sécurisée (MTN, Moov).
                    Nous ne conservons aucune information de paiement.
                </p>
                <p class="shop-secure"><a href="{{ route('panier.index') }}" style="color:var(--vert);font-weight:600;">← Modifier mon panier</a></p>
            </aside>
        </form>
    </div>
</div>

@endsection
