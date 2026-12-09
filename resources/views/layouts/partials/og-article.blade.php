{{-- ═══════════════════════════════════════════════════════
     APERÇU DE PARTAGE (Facebook, WhatsApp, X, LinkedIn…) POUR UN ARTICLE
     Usage, tout en haut d'une vue qui étend layouts.app (hors @section) :
         @include('layouts.partials.og-article', ['ogArticle' => $article])
     Sert pour la page article ET la page interview.
═══════════════════════════════════════════════════════ --}}
@php
    // 1re vraie image de l'article ; à défaut, la miniature d'une vidéo ; à défaut, le logo du site (layout)
    $ogImage = $ogArticle->medias->where('type', 'image')->first()?->url
        ?? $ogArticle->medias->first(fn ($m) => ! empty($m->url_thumbnail))?->url_thumbnail;

    if ($ogImage && ! Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }

    $ogDescription = Str::limit(
        trim(preg_replace('/\s+/', ' ', strip_tags($ogArticle->extrait ?: $ogArticle->contenu))),
        200
    );
@endphp
@section('og_type', 'article')
@section('og_title', e($ogArticle->titre))
@section('meta_description', e($ogDescription))
@if($ogImage)
    @section('og_image', e($ogImage))
@endif
