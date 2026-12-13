{{-- ═══════════════════════════════════════════════════════
     DIAPORAMA DE PHOTOS PRODUIT (défilement tactile, flèches, points, vignettes)
     Usage :
       @include('boutique.partials.slider', [
           'images' => $produit->galerie,   // liste d'adresses d'images
           'alt'    => $produit->nom,
           'href'   => $lien,               // facultatif : chaque photo devient un lien
           'thumbs' => true,                // facultatif : vignettes sous le diaporama (fiche produit)
           'auto'   => true,                // facultatif : défilement automatique au survol (cartes)
       ])
═══════════════════════════════════════════════════════ --}}
@php
    $images = array_values(array_filter($images ?? []));
    $alt    = $alt ?? '';
    $href   = $href ?? null;
    $thumbs = $thumbs ?? false;
    $auto   = $auto ?? false;
@endphp

@if(count($images) === 0)
    <div class="shop-noimg" role="img" aria-label="Pas de photo">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
    </div>
@else
<div class="jsl" @if($auto) data-auto @endif>
    <div class="jsl-stage">
        <div class="jsl-track" tabindex="0" aria-roledescription="carrousel" aria-label="Photos : {{ $alt }}">
            @foreach($images as $i => $src)
                @if($href)
                    <a href="{{ $href }}" class="jsl-slide" tabindex="-1">
                        <img src="{{ $src }}" alt="{{ $i === 0 ? $alt : '' }}" draggable="false" @if($i > 0) loading="lazy" @endif>
                    </a>
                @else
                    <div class="jsl-slide">
                        <img src="{{ $src }}" alt="{{ $alt }}" draggable="false" @if($i > 0) loading="lazy" @endif>
                    </div>
                @endif
            @endforeach
        </div>

        @if(count($images) > 1)
            <button type="button" class="jsl-btn jsl-prev" aria-label="Photo précédente">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <button type="button" class="jsl-btn jsl-next" aria-label="Photo suivante">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <div class="jsl-dots" aria-hidden="true">
                @foreach($images as $i => $src)
                    <span class="jsl-dot {{ $i === 0 ? 'is-active' : '' }}"></span>
                @endforeach
            </div>
        @endif
    </div>

    @if($thumbs && count($images) > 1)
        <div class="jsl-thumbs">
            @foreach($images as $i => $src)
                <button type="button" class="jsl-thumb {{ $i === 0 ? 'is-active' : '' }}" data-goto="{{ $i }}" aria-label="Afficher la photo {{ $i + 1 }}">
                    <img src="{{ $src }}" alt="" loading="lazy">
                </button>
            @endforeach
        </div>
    @endif
</div>
@endif

@once
@push('styles')
<style>
.jsl { position: relative; }
.jsl-stage { position: relative; aspect-ratio: 1 / 1; overflow: hidden; background: var(--gris-c); }
.jsl-track {
    display: flex; height: 100%; overflow-x: auto;
    scroll-snap-type: x mandatory; overscroll-behavior-x: contain;
    scrollbar-width: none; -ms-overflow-style: none;
}
.jsl-track::-webkit-scrollbar { display: none; }
.jsl-slide { flex: 0 0 100%; height: 100%; scroll-snap-align: center; display: block; }
.jsl-slide img { width: 100%; height: 100%; object-fit: cover; display: block; }

.jsl-btn {
    position: absolute; top: 50%; transform: translateY(-50%); z-index: 3;
    width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer;
    background: rgba(255,255,255,.94); color: var(--vert);
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,.2); opacity: 0; transition: opacity .2s;
}
.jsl-prev { left: 8px; }
.jsl-next { right: 8px; }
.jsl:hover .jsl-btn, .jsl:focus-within .jsl-btn { opacity: 1; }
@media (hover: none) { .jsl-btn { display: none; } }   /* écrans tactiles : on fait glisser du doigt */

.jsl-dots { position: absolute; left: 0; right: 0; bottom: 9px; z-index: 2; display: flex; justify-content: center; gap: 5px; pointer-events: none; }
.jsl-dot { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,.65); box-shadow: 0 0 0 1px rgba(0,0,0,.18); transition: transform .2s, background .2s; }
.jsl-dot.is-active { background: #fff; transform: scale(1.35); }

.jsl-thumbs { display: flex; gap: 8px; margin-top: 10px; overflow-x: auto; scrollbar-width: thin; padding-bottom: 4px; }
.jsl-thumb {
    flex: 0 0 64px; height: 64px; padding: 0; border-radius: 8px; overflow: hidden;
    border: 2px solid transparent; background: none; cursor: pointer; opacity: .7; transition: opacity .2s, border-color .2s;
}
.jsl-thumb:hover { opacity: 1; }
.jsl-thumb.is-active { border-color: var(--vert); opacity: 1; }
.jsl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }

@media (prefers-reduced-motion: reduce) { .jsl-track { scroll-behavior: auto; } }
</style>
@endpush

@push('scripts')
<script>
(function () {
    if (window.__jslBound) return;            // un seul jeu d'écouteurs, même avec Turbo
    window.__jslBound = true;

    const largeur = track => track.clientWidth || 1;
    const indexDe = track => Math.round(track.scrollLeft / largeur(track));

    function majIndicateurs(root, i) {
        root.querySelectorAll('.jsl-dot').forEach((d, k)   => d.classList.toggle('is-active', k === i));
        root.querySelectorAll('.jsl-thumb').forEach((t, k) => t.classList.toggle('is-active', k === i));
    }
    function aller(root, i) {
        const track = root.querySelector('.jsl-track');
        const n = track.children.length;
        const cible = ((i % n) + n) % n;
        track.scrollTo({ left: cible * largeur(track), behavior: 'smooth' });
        majIndicateurs(root, cible);
    }

    // Flèches et vignettes
    document.addEventListener('click', function (e) {
        const root = e.target.closest('.jsl');
        if (!root) return;
        const track = root.querySelector('.jsl-track');
        if (e.target.closest('.jsl-prev')) { e.preventDefault(); aller(root, indexDe(track) - 1); return; }
        if (e.target.closest('.jsl-next')) { e.preventDefault(); aller(root, indexDe(track) + 1); return; }
        const vignette = e.target.closest('.jsl-thumb');
        if (vignette) aller(root, parseInt(vignette.dataset.goto, 10));
    });

    // Points et vignettes suivent le défilement (l'évènement scroll ne « remonte » pas : on l'écoute en capture)
    let attente = false;
    document.addEventListener('scroll', function (e) {
        const track = e.target;
        if (attente || !(track instanceof Element) || !track.classList.contains('jsl-track')) return;
        attente = true;
        requestAnimationFrame(function () {
            attente = false;
            const root = track.closest('.jsl');
            if (root) majIndicateurs(root, indexDe(track));
        });
    }, { capture: true, passive: true });

    // Défilement automatique au survol d'une carte (souris uniquement, jamais en mode « réduire les animations »)
    if (window.matchMedia('(hover: hover)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const minuteurs = new WeakMap();

        document.addEventListener('mouseover', function (e) {
            const root = e.target.closest('.jsl[data-auto]');
            if (!root || minuteurs.has(root) || root.querySelectorAll('.jsl-slide').length < 2) return;
            minuteurs.set(root, setInterval(function () {
                if (!root.isConnected) { clearInterval(minuteurs.get(root)); minuteurs.delete(root); return; }
                aller(root, indexDe(root.querySelector('.jsl-track')) + 1);
            }, 1800));
        });

        document.addEventListener('mouseout', function (e) {
            const root = e.target.closest('.jsl[data-auto]');
            if (!root || root.contains(e.relatedTarget) || !minuteurs.has(root)) return;
            clearInterval(minuteurs.get(root));
            minuteurs.delete(root);
            aller(root, 0);                    // retour à la première photo
        });
    }
})();
</script>
@endpush
@endonce
