{{-- ═══════════════════════════════════════════════════════
     HERO DE LA PAGE ÉPOPÉE (Culture & Patrimoine)
     - images en fondu, réactives (s'adaptent à tous les écrans)
     - bandeau de texte qui change toutes les 5 secondes
     Inclus par pages/culture/patrimoine.blade.php (utilise $patrimoines)
═══════════════════════════════════════════════════════ --}}
@php
    // Diapositives de secours (utilisées si peu d'articles « patrimoine » ont une image)
    $epopeeSecours = [
        ['img' => asset('images/hero-trones-royaux.jpg'),
         'srcset' => asset('images/hero-trones-royaux-800.jpg') . ' 800w, ' . asset('images/hero-trones-royaux.jpg') . ' 1280w',
         'texte' => 'Les trônes royaux du Dahomey, parmi les trésors restitués par la France au Bénin en 2021.'],
        ['img' => 'https://images.unsplash.com/photo-1580130732478-4e339fb33746?w=1600&q=80',
         'texte' => 'Ouidah, mémoire de la Route des esclaves et berceau du Vodun.'],
        ['img' => 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=1600&q=80',
         'texte' => 'Ganvié, la cité lacustre sur pilotis du lac Nokoué.'],
        ['img' => 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1600&q=80',
         'texte' => 'Les Amazones du Dahomey, figures guerrières de l’histoire béninoise.'],
    ];

    // 1) première image fixe : les trônes royaux
    $epopeeSlides = collect([$epopeeSecours[0] + ['url' => null]]);

    // 2) puis les contenus récents qui ont une image (texte = titre, cliquable)
    foreach ($patrimoines->take(5) as $p) {
        if ($epopeeSlides->count() >= 5) break;
        $img = $p->medias->first()?->url;
        if ($img) {
            $epopeeSlides->push(['img' => $img, 'texte' => $p->titre, 'url' => route('culture.article', $p->slug)]);
        }
    }

    // 3) complété par les autres diapositives de secours jusqu'à 4 minimum
    foreach (array_slice($epopeeSecours, 1) as $s) {
        if ($epopeeSlides->count() >= 4) break;
        $epopeeSlides->push($s + ['url' => null]);
    }
@endphp

<section class="epopee-hero" id="epopeeHero" aria-roledescription="carrousel" aria-label="À la une du patrimoine">

    <div class="epopee-hero-slides">
        @foreach($epopeeSlides as $i => $s)
            <img class="epopee-hero-img {{ $i === 0 ? 'is-active' : '' }}"
                 src="{{ $s['img'] }}" alt=""
                 @if(!empty($s['srcset'])) srcset="{{ $s['srcset'] }}" sizes="100vw" @endif
                 @if($i > 0) loading="lazy" @endif>
        @endforeach
    </div>
    <div class="epopee-hero-overlay"></div>
    <div class="epopee-hero-pattern"></div>

    <div class="container epopee-hero-content">
        <h1>Culture &amp;<br><span class="accent">Patrimoine</span></h1>
        <p>Découvrez les sites, monuments et traditions qui font la richesse du Bénin.</p>
    </div>

    {{-- Bandeau de texte : change toutes les 5 secondes, en phase avec l'image --}}
    <div class="epopee-band">
        <div class="container epopee-band-inner">
            <span class="epopee-band-label"><i class="fa-solid fa-landmark"></i> À la une</span>

            <div class="epopee-band-texts" aria-live="off">
                @foreach($epopeeSlides as $i => $s)
                    @if($s['url'])
                        <a class="epopee-band-text {{ $i === 0 ? 'is-active' : '' }}" href="{{ $s['url'] }}">{{ Str::limit($s['texte'], 120) }}</a>
                    @else
                        <span class="epopee-band-text {{ $i === 0 ? 'is-active' : '' }}">{{ Str::limit($s['texte'], 120) }}</span>
                    @endif
                @endforeach
            </div>

            <div class="epopee-dots">
                @foreach($epopeeSlides as $i => $s)
                    <button type="button" class="epopee-dot {{ $i === 0 ? 'is-active' : '' }}"
                            aria-label="Afficher le contenu {{ $i + 1 }}"></button>
                @endforeach
            </div>
        </div>
    </div>
</section>

@push('styles')
<style>
/* ═══ HERO ÉPOPÉE — images réactives + bandeau de texte ═══ */
.epopee-hero {
    position: relative; display: flex; align-items: center; overflow: hidden;
    min-height: clamp(340px, 46vw, 480px);
    background: #0a1a0a;
}
.epopee-hero-slides { position: absolute; inset: 0; }
.epopee-hero-img {
    position: absolute; inset: 0; width: 100%; height: 100%;
    object-fit: cover; object-position: center;
    opacity: 0; transform: scale(1.06);
    transition: opacity 1s ease, transform 6s ease-out;
}
.epopee-hero-img.is-active { opacity: 1; transform: scale(1); }

.epopee-hero-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(135deg, rgba(27,94,32,.65) 0%, rgba(0,0,0,.45) 60%, transparent 100%);
}
/* Motif géométrique discret */
.epopee-hero-pattern {
    position: absolute; inset: 0; pointer-events: none;
    background-image:
        repeating-linear-gradient(0deg,  transparent, transparent 40px, rgba(255,215,0,.06) 40px, rgba(255,215,0,.06) 41px),
        repeating-linear-gradient(90deg, transparent, transparent 40px, rgba(255,215,0,.06) 40px, rgba(255,215,0,.06) 41px);
}
.epopee-hero-content { position: relative; z-index: 2; width: 100%; padding-top: 36px; padding-bottom: 80px; }
.epopee-hero-content h1 {
    font-family: var(--font-titre); font-size: clamp(2rem, 5.5vw, 3.2rem);
    font-weight: 700; color: #fff; line-height: 1.15;
}
.epopee-hero-content h1 .accent { color: var(--jaune); }
.epopee-hero-content p {
    color: rgba(255,255,255,.85); font-size: clamp(.88rem, 2vw, 1rem);
    margin-top: 10px; max-width: 520px;
}

/* Bandeau en bas du hero */
.epopee-band {
    position: absolute; left: 0; right: 0; bottom: 0; z-index: 3;
    background: rgba(0,0,0,.55); backdrop-filter: blur(4px);
    border-top: 3px solid var(--jaune);
}
.epopee-band-inner { display: flex; align-items: center; gap: 16px; min-height: 58px; }
.epopee-band-label {
    flex-shrink: 0; background: var(--jaune); color: #1a1a1a;
    font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    padding: 5px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;
}
.epopee-band-texts { position: relative; flex: 1; min-width: 0; height: 2.9em; }
.epopee-band-text {
    position: absolute; left: 0; right: 0; top: 50%;
    display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden;
    color: #fff; font-size: .95rem; font-weight: 600; line-height: 1.4;
    opacity: 0; transform: translateY(calc(-50% + 10px));
    transition: opacity .5s ease, transform .5s ease;
    pointer-events: none;
}
.epopee-band-text.is-active { opacity: 1; transform: translateY(-50%); pointer-events: auto; }
a.epopee-band-text:hover { color: var(--jaune); }

.epopee-dots { flex-shrink: 0; display: flex; gap: 8px; }
.epopee-dot {
    width: 8px; height: 8px; padding: 0; border: none; border-radius: 50%; cursor: pointer;
    background: rgba(255,255,255,.4); transition: background .25s, transform .25s;
}
.epopee-dot.is-active { background: var(--jaune); transform: scale(1.3); }

@media (max-width: 600px) {
    .epopee-hero-content { padding-top: 28px; padding-bottom: 76px; }
    .epopee-band-inner { gap: 10px; min-height: 52px; }
    .epopee-band-text { font-size: .85rem; }
    .epopee-dots { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    .epopee-hero-img, .epopee-band-text { transition: none; }
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    const hero = document.getElementById('epopeeHero');
    if (!hero || hero.dataset.ready) return;
    hero.dataset.ready = '1';

    const imgs  = hero.querySelectorAll('.epopee-hero-img');
    const texts = hero.querySelectorAll('.epopee-band-text');
    const dots  = hero.querySelectorAll('.epopee-dot');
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
            if (!hero.isConnected) { stop(); return; }   // page quittée (Turbo)
            if (document.hidden) return;                  // onglet en arrière-plan
            show(current + 1);
        }, DELAY);
    }

    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); start(); }));

    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    hero.addEventListener('touchstart', stop, { passive: true });
    hero.addEventListener('touchend', start, { passive: true });

    start();
})();
</script>
@endpush
