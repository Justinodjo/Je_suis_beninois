{{-- Carte produit avec diaporama de photos. Usage : @include('boutique.partials.card', ['produit' => $produit]) --}}
@php
    $rupture = $produit->stockTotal() <= 0;
    $lien    = route('boutique.show', $produit->slug);
@endphp
<article class="shop-card">
    <div class="shop-card-img">
        @include('boutique.partials.slider', [
            'images' => $produit->galerie,
            'alt'    => $produit->nom,
            'href'   => $lien,
            'auto'   => true,
        ])
        <span class="shop-badge">{{ $produit->type_label }}</span>
        @if($rupture)<span class="shop-badge shop-badge--out">Rupture</span>@endif
    </div>
    <a href="{{ $lien }}" class="shop-card-body">
        <div class="shop-card-name">{{ $produit->nom }}</div>
        <div class="shop-price">{{ number_format($produit->prix, 0, ',', ' ') }} FCFA</div>
    </a>
</article>
