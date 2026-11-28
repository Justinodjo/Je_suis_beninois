@php $badge = $badge ?? ($article->categories->first()?->nom ?? 'Actualités'); @endphp
<article class="mod-card">
    <div class="mod-card-img">
        <a href="{{ route('culture.article', $article->slug) }}">
            <img src="{{ $article->medias->first()?->url ?? 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=600&q=80' }}"
                 alt="{{ $article->titre }}">
        </a>
        <span class="mod-card-badge">{{ $badge }}</span>
    </div>
    <div class="mod-card-body">
        <h3 class="mod-card-title">
            <a href="{{ route('culture.article', $article->slug) }}">
                {{ Str::limit($article->titre, 70) }}
            </a>
        </h3>
        <p class="mod-card-excerpt">
            {{ Str::limit($article->extrait ?? strip_tags($article->contenu), 100) }}
        </p>
        <div class="mod-card-footer">
            <div class="mod-card-meta">
                <span><i class="fa-regular fa-calendar"></i> {{ $article->created_at?->diffForHumans() }}</span>
                <span><i class="fa-regular fa-eye"></i> {{ number_format($article->nb_vues) }}</span>
            </div>
        </div>
    </div>
</article>