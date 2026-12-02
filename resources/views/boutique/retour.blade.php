{{-- ═══════════════════════════════════════════════════════
     BOUTIQUE — retour après paiement / suivi de commande
     Route: GET /commande/{numero} → CommandeController@retour
     Variables: $commande
═══════════════════════════════════════════════════════ --}}
@extends('layouts.app')

@section('title', 'Ma commande ' . $commande->numero . ' — Je Suis Béninois')

@push('styles')
    @include('boutique.partials.styles')
@endpush

@php
    $paye    = in_array($commande->statut, ['payee', 'expediee', 'livree'], true);
    $echec   = in_array($commande->statut, ['echouee', 'annulee'], true);
    $attente = $commande->statut === 'en_attente';
@endphp

@section('content')

<section class="shop-hero">
    <div class="container"><h1>Ma commande</h1></div>
</section>

<div class="shop-wrap">
    <div class="container" style="max-width:760px;">

        @if(session('erreur'))
            <div class="shop-alert shop-alert--err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('erreur') }}</div>
        @endif

        <div class="shop-box shop-status">
            @if($paye)
                <div class="shop-status-icon shop-status-icon--ok"><i class="fa-solid fa-check"></i></div>
                <h2>Merci pour votre commande !</h2>
                <p>Votre paiement a bien été reçu. Nous vous contacterons au <strong>{{ $commande->telephone }}</strong> pour organiser la livraison.</p>
            @elseif($attente)
                <div class="shop-status-icon shop-status-icon--wait"><i class="fa-solid fa-hourglass-half"></i></div>
                <h2>Paiement en attente</h2>
                <p>Nous n'avons pas encore reçu la confirmation de votre paiement. Si vous venez de payer, patientez un instant puis actualisez cette page.</p>
            @else
                <div class="shop-status-icon shop-status-icon--err"><i class="fa-solid fa-xmark"></i></div>
                <h2>{{ $commande->statut === 'annulee' ? 'Paiement annulé' : 'Paiement non abouti' }}</h2>
                <p>Le paiement n'a pas été finalisé. Aucun montant n'a été prélevé pour cette commande. Vous pouvez réessayer.</p>
            @endif

            <div class="shop-num">{{ $commande->numero }}</div>
            <p style="font-size:.8rem;">Conservez ce numéro pour suivre votre commande.</p>

            <div class="shop-actions">
                @if($attente || $echec)
                    <form method="POST" action="{{ route('commande.payer', $commande->numero) }}" data-turbo="false">
                        @csrf
                        <button type="submit" class="shop-btn shop-btn--inline">
                            <i class="fa-solid fa-mobile-screen-button"></i> {{ $attente ? 'Payer maintenant' : 'Réessayer le paiement' }}
                        </button>
                    </form>
                @endif

                @if($attente)
                    <a href="{{ route('commande.retour', $commande->numero) }}" class="shop-btn shop-btn--ghost shop-btn--inline">
                        <i class="fa-solid fa-rotate"></i> Actualiser
                    </a>
                @endif

                <a href="{{ route('boutique.index') }}" class="shop-btn shop-btn--ghost shop-btn--inline">Retour à la boutique</a>
            </div>
        </div>

        <div class="shop-box" style="margin-top:20px;">
            <h2>Récapitulatif</h2>

            @foreach($commande->lignes as $ligne)
                <div class="sum-row">
                    <span>{{ $ligne->quantite }} × {{ $ligne->produit_nom }}
                        @if($ligne->libelle_variante)<br><small style="color:var(--gris-t);">{{ $ligne->libelle_variante }}</small>@endif
                    </span>
                    <span>{{ number_format($ligne->total, 0, ',', ' ') }} FCFA</span>
                </div>
            @endforeach

            <div class="sum-row" style="margin-top:6px;"><span>Sous-total</span><span>{{ number_format($commande->sous_total, 0, ',', ' ') }} FCFA</span></div>
            <div class="sum-row">
                <span>Livraison</span>
                <span>{{ $commande->frais_livraison > 0 ? number_format($commande->frais_livraison, 0, ',', ' ') . ' FCFA' : 'Offerte' }}</span>
            </div>
            <div class="sum-row sum-row--total"><span>Total</span><span>{{ number_format($commande->total, 0, ',', ' ') }} FCFA</span></div>

            <div style="margin-top:18px;font-size:.84rem;color:var(--text-l);line-height:1.7;">
                <strong>Livraison à :</strong> {{ $commande->nom_client }}, {{ $commande->ville }} — {{ $commande->adresse }}
            </div>
        </div>
    </div>
</div>

@endsection
