{{-- ═══════════════════════════════════════════════════════
     ACCUEIL MAGAZINE — cartes « classiques » (image + pastille + extrait)
     Inclus par pages/accueil.blade.php
     Variables : $categories, $articlesByCategory, $dernieres, $enContinu, $videosRecentes
═══════════════════════════════════════════════════════ --}}
@php
    $fallback = 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=600&q=80';
    $blocsAffiches = 0;
@endphp

<div class="mag">

    {{-- ══ 1. DERNIÈRES ACTUALITÉS : 3 cartes ══ --}}
    @if(isset($dernieres) && $dernieres->isNotEmpty())
    <section class="mag-bloc">
        <div class="container">
            <a class="mag-title" href="{{ route('actualites') }}">
                Dernières actualités <i class="fa-solid fa-chevron-right"></i>
            </a>

            <div class="jsb-grid">
                @foreach($dernieres->take(3) as $article)
                <article class="jsb-card">
                    <div class="jsb-card-img">
                        <a href="{{ route('culture.article', $article->slug) }}">
                            <img src="{{ $article->medias->first()?->url ?? $fallback }}" alt="{{ $article->titre }}" loading="lazy">
                        </a>
                        <span class="jsb-card-badge">{{ $article->categories->first()?->nom ?? 'Actualités' }}</span>
                    </div>
                    <div class="jsb-card-body">
                        <h3 class="jsb-card-title">
                            <a href="{{ route('culture.article', $article->slug) }}">{{ Str::limit($article->titre, 70) }}</a>
                        </h3>
                        <p class="jsb-card-excerpt">{{ Str::limit($article->extrait ?? strip_tags($article->contenu), 100) }}</p>
                        <div class="jsb-card-footer">
                            <div class="jsb-card-meta">
                                <span><i class="fa-regular fa-calendar"></i> {{ $article->created_at?->diffForHumans() }}</span>
                                <span><i class="fa-regular fa-eye"></i> {{ number_format($article->nb_vues) }}</span>
                            </div>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ══ 2. EN CONTINU : boîte avec les heures ══ --}}
    @if(isset($enContinu) && $enContinu->isNotEmpty())
    <section class="mag-bloc mag-bloc--flush">
        <div class="container">
            <div class="mag-continu">
                <a class="mag-title mag-title--center" href="{{ route('actualites') }}">
                    En continu <i class="fa-solid fa-chevron-right"></i>
                </a>
                <ol class="mag-timeline">
                    @foreach($enContinu as $a)
                    <li>
                        <span class="mag-time">{{ $a->created_at?->timezone('Africa/Porto-Novo')->format('H:i') }}</span>
                        <div class="mag-tl-body">
                            <div class="mag-label">{{ $a->categories->first()?->nom ?? 'Actualités' }}</div>
                            <a class="mag-tl-title" href="{{ route('culture.article', $a->slug) }}">
                                {{ Str::limit($a->titre, 110) }}
                            </a>
                        </div>
                    </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
    @endif

    {{-- ══ 3. PUBLICITÉ ══ --}}
    <div class="container">
        @include('layouts.partials.ad-slot', ['emplacement' => 'banniere_contenu'])
    </div>

    {{-- ══ 4. UN BLOC PAR CATÉGORIE : 3 derniers articles ══ --}}
    @foreach($categories as $category)
        @php $articles = collect($articlesByCategory[$category->id] ?? [])->take(3); @endphp
        @continue($articles->isEmpty())

        @php $blocsAffiches++; @endphp

        <section class="mag-bloc" aria-labelledby="mag-{{ $category->id }}">
            <div class="container">
                <a class="mag-title" id="mag-{{ $category->id }}"
                   href="{{ route('actualites', ['category' => $category->id]) }}">
                    {{ $category->nom }} <i class="fa-solid fa-chevron-right"></i>
                </a>

                <div class="jsb-grid">
                    @foreach($articles as $article)
                    <article class="jsb-card">
                        <div class="jsb-card-img">
                            <a href="{{ route('culture.article', $article->slug) }}">
                                <img src="{{ $article->medias->first()?->url ?? $fallback }}" alt="{{ $article->titre }}" loading="lazy">
                            </a>
                            <span class="jsb-card-badge">{{ $category->nom }}</span>
                        </div>
                        <div class="jsb-card-body">
                            <h3 class="jsb-card-title">
                                <a href="{{ route('culture.article', $article->slug) }}">{{ Str::limit($article->titre, 70) }}</a>
                            </h3>
                            <p class="jsb-card-excerpt">{{ Str::limit($article->extrait ?? strip_tags($article->contenu), 100) }}</p>
                            <div class="jsb-card-footer">
                                <div class="jsb-card-meta">
                                    <span><i class="fa-regular fa-calendar"></i> {{ $article->created_at?->diffForHumans() }}</span>
                                    <span><i class="fa-regular fa-eye"></i> {{ number_format($article->nb_vues) }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ══ 5. NOS VIDÉOS : bloc sombre après le 2e bloc ══ --}}
        @if($blocsAffiches === 2 && isset($videosRecentes) && $videosRecentes->isNotEmpty())
        <section class="mag-bloc mag-bloc--dark">
            <div class="container">
                <a class="mag-title mag-title--light" href="{{ route('galerie') }}#videos-section">
                    Nos vidéos <i class="fa-solid fa-chevron-right"></i>
                </a>
                <div class="mag-videos">
                    @foreach($videosRecentes as $v)
                    <a href="{{ route('galerie') }}#videos-section" class="mag-video">
                        <div class="mag-video-img">
                            @if($v->url_thumbnail)
                                <img src="{{ $v->url_thumbnail }}" alt="" loading="lazy">
                            @endif
                            <span class="mag-play"><i class="fa-solid fa-play"></i></span>
                        </div>
                        <div class="mag-video-title">{{ Str::limit($v->titre ?? $v->nom ?? 'Vidéo', 90) }}</div>
                    </a>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
    @endforeach
</div>

@push('styles')
<style>
/* ═══ ACCUEIL MAGAZINE ═══ */
.mag-bloc { background: var(--sable, #F1ECE0); padding: 40px 0 8px; }
.mag-bloc--flush { padding-top: 0; }
.mag-bloc--dark { background: #141414; border-top: 3px solid var(--rouge); padding: 40px 0 44px; margin-top: 32px; }

.mag-title {
    display: inline-flex; align-items: center; gap: 10px;
    font-family: var(--font-titre); font-size: 1.7rem; font-weight: 800;
    color: var(--text); margin-bottom: 22px;
}
.mag-title i { font-size: .9rem; color: var(--vert); transition: transform .2s; }
.mag-title:hover i { transform: translateX(4px); }
.mag-title--center { display: flex; justify-content: center; margin: 4px 0 20px; font-size: 1.35rem; }
.mag-title--light { color: #fff; }
.mag-title--light i { color: var(--jaune); }

.mag-label {
    font-size: .68rem; font-weight: 700; letter-spacing: .06em;
    text-transform: uppercase; color: var(--gris-t); margin-bottom: 4px;
}

/* ═══ CARTES (style classique de l'accueil) ═══ */
.jsb-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 26px; margin-bottom: 40px; }
.jsb-card {
    background: #fff; border-radius: 14px; overflow: hidden; min-width: 0;
    box-shadow: 0 1px 3px rgba(15,61,20,.06);
    transition: transform .3s cubic-bezier(.4,0,.2,1), box-shadow .3s;
    animation: jsbIn .5s ease both;
}
.jsb-card:hover { transform: translateY(-6px); box-shadow: 0 20px 40px rgba(15,61,20,.14); }
.jsb-card-img { position: relative; overflow: hidden; height: 190px; }
.jsb-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s cubic-bezier(.4,0,.2,1); }
.jsb-card:hover .jsb-card-img img { transform: scale(1.08); }
.jsb-card-badge {
    position: absolute; top: 14px; left: 14px;
    background: rgba(27,94,32,.92); backdrop-filter: blur(4px); color: #fff;
    padding: 4px 12px; border-radius: 20px;
    font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
}
.jsb-card-body { padding: 20px; }
.jsb-card-title {
    font-family: var(--font-titre); font-size: 1.05rem; font-weight: 700;
    line-height: 1.35; color: var(--text); margin-bottom: 10px;
}
.jsb-card-title a:hover { color: var(--vert); }
.jsb-card-excerpt { font-size: .84rem; color: var(--text-l); line-height: 1.6; margin-bottom: 16px; }
.jsb-card-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding-top: 14px; border-top: 1px solid var(--gris-c);
}
.jsb-card-meta { display: flex; align-items: center; gap: 12px; font-size: .74rem; color: var(--gris-t); }
.jsb-card-meta span { display: flex; align-items: center; gap: 5px; }
.jsb-card-meta i { color: var(--vert); font-size: .78rem; }
@keyframes jsbIn { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }

/* ═══ EN CONTINU ═══ */
.mag-continu {
    background: #fff; border-radius: 14px; padding: 22px 26px 12px;
    box-shadow: 0 1px 3px rgba(15,61,20,.06); margin-bottom: 32px;
}
.mag-timeline { list-style: none; margin: 0 0 8px 8px; padding: 0; border-left: 2px solid var(--rouge); }
.mag-timeline li { display: flex; gap: 14px; padding-bottom: 20px; }
.mag-timeline li:last-child { padding-bottom: 8px; }
.mag-time {
    flex-shrink: 0; align-self: flex-start; margin-left: -2px; padding: 4px 9px;
    background: var(--rouge); color: #fff; font-size: .8rem; font-weight: 700;
}
.mag-tl-body { min-width: 0; }
.mag-tl-title { font-size: .95rem; font-weight: 600; line-height: 1.35; color: var(--text); }
.mag-tl-title:hover { color: var(--vert); }

/* ═══ NOS VIDÉOS (fond sombre) ═══ */
.mag-videos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
.mag-video { display: block; min-width: 0; }
.mag-video-img {
    position: relative; aspect-ratio: 16/10; overflow: hidden; margin-bottom: 10px; border-radius: 10px;
    background: linear-gradient(135deg, #2a2a2a, #0e0e0e);
}
.mag-video-img img { width: 100%; height: 100%; object-fit: cover; opacity: .85; }
.mag-play {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
    width: 52px; height: 52px; border-radius: 50%;
    background: rgba(255,255,255,.92); color: var(--vert);
    display: flex; align-items: center; justify-content: center; font-size: 1.1rem;
    transition: transform .2s;
}
.mag-video:hover .mag-play { transform: translate(-50%, -50%) scale(1.1); }
.mag-video-title { font-size: .95rem; font-weight: 700; line-height: 1.32; color: #fff; }

/* ═══ RESPONSIVE ═══ */
@media (max-width: 1024px) {
    .jsb-grid { grid-template-columns: repeat(2, 1fr); }
    .mag-videos { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .mag-title { font-size: 1.45rem; }
    .jsb-grid, .mag-videos { grid-template-columns: 1fr; }
    .mag-continu { padding: 18px 16px 8px; }
}
@media (prefers-reduced-motion: reduce) {
    .jsb-card { animation: none; transition: none; }
}
</style>
@endpush
