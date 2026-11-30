{{-- ═══════════════════════════════════════════════════════
     ACCUEIL MAGAZINE (inspiré de RFI)
     Inclus par pages/accueil.blade.php
     Variables : $categories, $articlesByCategory, $dernieres, $enContinu, $videosRecentes
═══════════════════════════════════════════════════════ --}}
@php
    $fallback = 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=900&q=80';
    $blocsAffiches = 0;
@endphp

<div class="mag">

    {{-- ══ 1. DERNIÈRES ACTUALITÉS : grille de cartes sur 2 colonnes ══ --}}
    @if(isset($dernieres) && $dernieres->isNotEmpty())
    <section class="mag-bloc">
        <div class="container">
            <a class="mag-title" href="{{ route('actualites') }}">
                Dernières actualités <i class="fa-solid fa-chevron-right"></i>
            </a>
            <div class="mag-cards">
                @foreach($dernieres as $a)
                <a href="{{ route('culture.article', $a->slug) }}" class="mag-card">
                    <div class="mag-card-img">
                        <img src="{{ $a->medias->first()?->url ?? $fallback }}" alt="{{ $a->titre }}" loading="lazy">
                    </div>
                    <div class="mag-label">{{ $a->categories->first()?->nom ?? 'Actualités' }}</div>
                    <h3 class="mag-card-title">{{ Str::limit($a->titre, 100) }}</h3>
                </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ══ 2. EN CONTINU : boîte grise avec les heures ══ --}}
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

    {{-- ══ 3. PUBLICITÉ (emplacement « entre les contenus ») ══ --}}
    <div class="container">
        @include('layouts.partials.ad-slot', ['emplacement' => 'banniere_contenu'])
    </div>

    {{-- ══ 4. UN BLOC PAR CATÉGORIE ══ --}}
    @foreach($categories as $category)
        @php $articles = collect($articlesByCategory[$category->id] ?? []); @endphp
        @continue($articles->isEmpty())

        @php
            $blocsAffiches++;
            $lead   = $articles->first();
            $others = $articles->slice(1, 3);
        @endphp

        <section class="mag-bloc {{ $blocsAffiches % 2 === 1 ? 'mag-bloc--alt' : '' }}" aria-labelledby="mag-{{ $category->id }}">
            <div class="container">
                <a class="mag-title" id="mag-{{ $category->id }}"
                   href="{{ route('actualites', ['category' => $category->id]) }}">
                    {{ $category->nom }} <i class="fa-solid fa-chevron-right"></i>
                </a>

                <div class="mag-grid {{ $others->isEmpty() ? 'mag-grid--solo' : '' }}">

                    {{-- Article en vedette --}}
                    <a href="{{ route('culture.article', $lead->slug) }}" class="mag-lead">
                        <div class="mag-lead-img">
                            <img src="{{ $lead->medias->first()?->url ?? $fallback }}" alt="{{ $lead->titre }}" loading="lazy">
                        </div>
                        <h3 class="mag-lead-title">{{ Str::limit($lead->titre, 100) }}</h3>
                        <div class="mag-meta">
                            <span>{{ $lead->created_at?->diffForHumans() }}</span>
                            <span><i class="fa-regular fa-eye"></i> {{ number_format($lead->nb_vues) }}</span>
                        </div>
                    </a>

                    {{-- Les suivants : vignette à gauche, texte à droite --}}
                    @if($others->isNotEmpty())
                    <div class="mag-list">
                        @foreach($others as $article)
                        <a href="{{ route('culture.article', $article->slug) }}" class="mag-item">
                            <div class="mag-item-thumb">
                                <img src="{{ $article->medias->first()?->url ?? $fallback }}" alt="{{ $article->titre }}" loading="lazy">
                            </div>
                            <div class="mag-item-text">
                                <div class="mag-label">{{ $category->nom }}</div>
                                <div class="mag-item-title">{{ Str::limit($article->titre, 90) }}</div>
                                <div class="mag-meta"><span>{{ $article->created_at?->diffForHumans() }}</span></div>
                            </div>
                        </a>
                        @endforeach
                    </div>
                    @endif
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
.mag-bloc { background: #fff; padding: 36px 0; }
.mag-bloc--alt { background: var(--sable, #F1ECE0); }
.mag-bloc--flush { padding-top: 0; }
/* Nos vidéos : vert très foncé au lieu du noir */
.mag-bloc--dark { background: var(--vert-encre, #0F3D14); border-top: 3px solid var(--jaune); padding: 40px 0 44px; }

 border-top: 3px solid var(--rouge); padding: 40px 0 44px; }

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
.mag-meta { display: flex; gap: 12px; font-size: .76rem; color: var(--gris-t); }
.mag-meta i { color: var(--vert); margin-right: 4px; }

/* — Grille de cartes sur 2 colonnes — */
.mag-cards { display: grid; grid-template-columns: repeat(2, 1fr); gap: 28px 24px; }
.mag-card { display: block; min-width: 0; }
.mag-card-img { aspect-ratio: 16/10; overflow: hidden; background: var(--gris-c); margin-bottom: 10px; }
.mag-card-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
.mag-card:hover .mag-card-img img { transform: scale(1.04); }
.mag-card-title { font-size: 1.05rem; font-weight: 700; line-height: 1.32; color: var(--text); }
.mag-card:hover .mag-card-title { color: var(--vert); }

/* En continu : fond beige clair de votre site */
.mag-continu { background: var(--gris-c); padding: 22px 26px 12px; }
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

/* — Bloc par catégorie : vedette | liste (50/50) — */
.mag-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; }
.mag-grid--solo { grid-template-columns: 1fr; max-width: 640px; }
.mag-grid > * { min-width: 0; }
.mag-lead { display: block; }
.mag-lead-img { aspect-ratio: 16/10; overflow: hidden; background: var(--gris-c); margin-bottom: 12px; }
.mag-lead-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
.mag-lead:hover .mag-lead-img img { transform: scale(1.04); }
.mag-lead-title {
    font-family: var(--font-titre); font-size: clamp(1.25rem, 2vw, 1.6rem);
    font-weight: 800; line-height: 1.22; color: var(--text); margin-bottom: 8px;
}
.mag-lead:hover .mag-lead-title { color: var(--vert); }

.mag-list { display: flex; flex-direction: column; gap: 22px; }
.mag-item { display: flex; gap: 16px; align-items: flex-start; }
.mag-item-thumb { flex: 0 0 42%; aspect-ratio: 16/10; overflow: hidden; background: var(--gris-c); }
.mag-item-thumb img { width: 100%; height: 100%; object-fit: cover; }
.mag-item-text { min-width: 0; }
.mag-item-title { font-size: .98rem; font-weight: 700; line-height: 1.32; color: var(--text); margin-bottom: 6px; }
.mag-item:hover .mag-item-title { color: var(--vert); }

/* — Nos vidéos (fond sombre) — */
.mag-videos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
.mag-video { display: block; min-width: 0; }
.mag-video-img {
    position: relative; aspect-ratio: 16/10; overflow: hidden; margin-bottom: 10px;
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

/* — Responsive — */
@media (max-width: 900px) {
    .mag-grid { grid-template-columns: 1fr; }
    .mag-videos { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
    .mag-bloc { padding: 28px 0; }
    .mag-title { font-size: 1.45rem; }
    .mag-cards { grid-template-columns: 1fr; gap: 24px; }
    .mag-videos { grid-template-columns: 1fr; }
    .mag-continu { padding: 18px 16px 8px; }
    .mag-item-thumb { flex-basis: 40%; }
}
</style>
@endpush
