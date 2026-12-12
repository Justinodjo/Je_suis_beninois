{{-- ═══════════════════════════════════════════════════════
     HERO DE LA PAGE CULTURE
     - images en fondu (réactives : s'adaptent à toutes les tailles d'écran)
     - bandeau de texte qui change toutes les 5 secondes
     Inclus par pages/culture/index.blade.php (utilise $articles)
═══════════════════════════════════════════════════════ --}}
@php
    // Diapositives de secours (utilisées si peu d'articles ont une image)
    $heroSecours = [
        ['img' => asset('images/hero-trones-royaux.jpg'),
         'srcset' => asset('images/hero-trones-royaux-800.jpg') . ' 800w, ' . asset('images/hero-trones-royaux.jpg') . ' 1280w',
         'texte' => 'Les trônes royaux du Dahomey, parmi les trésors restitués par la France au Bénin en 2021.'],
        ['img' => 'https://images.unsplash.com/photo-1580130732478-4e339fb33746?w=1600&q=80',
         'texte' => 'Musique, danses et cérémonies : un héritage vivant transmis depuis des siècles.'],
        ['img' => 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=1600&q=80',
         'texte' => 'Artisanat et savoir-faire local : l’âme créative du Bénin.'],
        ['img' => 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1600&q=80',
         'texte' => 'Monuments, traditions et figures qui font l’identité culturelle du Bénin.'],
    ];

    // 1) première image fixe : les trônes royaux
    $heroSlides = collect([$heroSecours[0] + ['url' => null]]);

    // 2) puis les contenus récents qui ont une image (texte = titre, cliquable)
    foreach ($articles->take(5) as $a) {
        if ($heroSlides->count() >= 5) break;
        $img = $a->medias->first()?->url;
        if ($img) {
            $heroSlides->push(['img' => $img, 'texte' => $a->titre, 'url' => route('culture.article', $a->slug)]);
        }
    }

    // 3) complété par les autres diapositives de secours jusqu'à 4 minimum
    foreach (array_slice($heroSecours, 1) as $s) {
        if ($heroSlides->count() >= 4) break;
        $heroSlides->push($s + ['url' => null]);
    }
@endphp

<section class="culture-hero" id="cultureHero" aria-roledescription="carrousel" aria-label="À la une de la culture">

    {{-- Images : plein cadre, recadrées automatiquement (object-fit: cover) --}}
    <div class="culture-hero-slides">
        @foreach($heroSlides as $i => $s)
            <img class="culture-hero-img {{ $i === 0 ? 'is-active' : '' }}"
                 src="{{ $s['img'] }}" alt=""
                 @if(!empty($s['srcset'])) srcset="{{ $s['srcset'] }}" sizes="100vw" @endif
                 @if($i > 0) loading="lazy" @endif>
        @endforeach
    </div>
    <div class="culture-hero-overlay"></div>

    <div class="container culture-hero-content">
        <h1>Culture &amp; Histoire</h1>
        <p>Explorez les traditions, événements et figures qui font l’identité culturelle du Bénin.</p>
    </div>

    {{-- Bandeau de texte : change toutes les 5 secondes, en phase avec l'image --}}
    <div class="culture-band">
        <div class="container culture-band-inner">
            <span class="culture-band-label"><i class="fa-solid fa-star"></i> À la une</span>

            <div class="culture-band-texts" aria-live="off">
                @foreach($heroSlides as $i => $s)
                    @if($s['url'])
                        <a class="culture-band-text {{ $i === 0 ? 'is-active' : '' }}" href="{{ $s['url'] }}">{{ Str::limit($s['texte'], 120) }}</a>
                    @else
                        <span class="culture-band-text {{ $i === 0 ? 'is-active' : '' }}">{{ Str::limit($s['texte'], 120) }}</span>
                    @endif
                @endforeach
            </div>

            <div class="culture-dots">
                @foreach($heroSlides as $i => $s)
                    <button type="button" class="culture-dot {{ $i === 0 ? 'is-active' : '' }}"
                            data-slide="{{ $i }}" aria-label="Afficher le contenu {{ $i + 1 }}"></button>
                @endforeach
            </div>
        </div>
    </div>
</section>

@push('styles')
<style>
/* ═══ HERO CULTURE — images réactives + bandeau de texte ═══ */
.culture-hero {
    position: relative; display: flex; align-items: center; overflow: hidden;
    min-height: clamp(340px, 46vw, 480px);  /* s'adapte à l'écran, et grandit si le texte est long */
    background: #0a1a0a;
}
.culture-hero-slides { position: absolute; inset: 0; }
.culture-hero-img {
    position: absolute; inset: 0; width: 100%; height: 100%;
    object-fit: cover; object-position: center;
    opacity: 0; transform: scale(1.06);
    transition: opacity 1s ease, transform 6s ease-out;
}
.culture-hero-img.is-active { opacity: 1; transform: scale(1); }

.culture-hero-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(27,94,32,.65), rgba(0,0,0,.45));
}
.culture-hero-content { position: relative; z-index: 2; color: #fff; width: 100%; padding-top: 36px; padding-bottom: 80px; }
.culture-hero-content h1 { font-family: var(--font-titre); font-size: clamp(1.9rem, 5vw, 3.1rem); line-height: 1.12; margin-bottom: 10px; }
.culture-hero-content p  { font-size: clamp(.9rem, 2vw, 1.05rem); max-width: 620px; opacity: .92; }

/* Bandeau en bas du hero */
.culture-band {
    position: absolute; left: 0; right: 0; bottom: 0; z-index: 3;
    background: rgba(0,0,0,.55); backdrop-filter: blur(4px);
    border-top: 3px solid var(--jaune);
}
.culture-band-inner { display: flex; align-items: center; gap: 16px; min-height: 58px; }
.culture-band-label {
    flex-shrink: 0; background: var(--jaune); color: #1a1a1a;
    font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    padding: 5px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;
}
.culture-band-texts { position: relative; flex: 1; min-width: 0; height: 2.9em; }
.culture-band-text {
    position: absolute; left: 0; right: 0; top: 50%;
    display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden;
    color: #fff; font-size: .95rem; font-weight: 600; line-height: 1.4;
    opacity: 0; transform: translateY(calc(-50% + 10px));
    transition: opacity .5s ease, transform .5s ease;
    pointer-events: none;
}
.culture-band-text.is-active { opacity: 1; transform: translateY(-50%); pointer-events: auto; }
a.culture-band-text:hover { color: var(--jaune); }

.culture-dots { flex-shrink: 0; display: flex; gap: 8px; }
.culture-dot {
    width: 8px; height: 8px; padding: 0; border: none; border-radius: 50%; cursor: pointer;
    background: rgba(255,255,255,.4); transition: background .25s, transform .25s;
}
.culture-dot.is-active { background: var(--jaune); transform: scale(1.3); }

@media (max-width: 600px) {
    .culture-hero-content { padding-top: 28px; padding-bottom: 76px; }
    .culture-band-inner { gap: 10px; min-height: 52px; }
    .culture-band-text { font-size: .85rem; }
    .culture-dots { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    .culture-hero-img, .culture-band-text { transition: none; }
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    const hero = document.getElementById('cultureHero');
    if (!hero || hero.dataset.ready) return;
    hero.dataset.ready = '1';

    const imgs  = hero.querySelectorAll('.culture-hero-img');
    const texts = hero.querySelectorAll('.culture-band-text');
    const dots  = hero.querySelectorAll('.culture-dot');
    if (imgs.length < 2) return;

    const DELAY = 5000;   // 5 secondes
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;

    function show(n) {
        current = (n + imgs.length) % imgs.length;
        imgs.forEach((el, k)  => el.classList.toggle('is-active', k === current));
        texts.forEach((el, k) => el.classList.toggle('is-active', k === current));
        dots.forEach((el, k)  => el.classList.toggle('is-active', k === current));
    }
    function stop() { if (timer) clearInterval(timer); timer = null; }
    function start() {
        if (reduceMotion) return;
        stop();
        timer = setInterval(function () {
            if (!hero.isConnected) { stop(); return; }          // page quittée (Turbo)
            if (document.hidden) return;                         // onglet en arrière-plan
            show(current + 1);
        }, DELAY);
    }

    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); start(); }));

    // Pause quand on survole ou touche le hero
    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    hero.addEventListener('touchstart', stop, { passive: true });
    hero.addEventListener('touchend', start, { passive: true });

    start();
})();
</script>
@endpush
