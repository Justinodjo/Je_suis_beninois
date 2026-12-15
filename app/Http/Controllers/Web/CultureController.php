<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Media;
use App\Models\Category;

class CultureController extends Controller
{
    /**
     * ✅ Index culture
     */
        public function index()
    {
        $cultureIds = $this->cultureCategoryIds();
        $epopeeIds  = $this->epopeeCategoryIds();

        $query = Article::with(['medias', 'categories', 'user'])
            ->where('statut', 'publié');

        if ($cultureIds->isNotEmpty()) {
            // Rubrique Culture : articles de la catégorie « Culture » (+ traditions),
            // sans les contenus de la rubrique Épopée.
            $query->where(function ($q) use ($cultureIds) {
                $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $cultureIds))
                  ->orWhere('type', 'tradition');
            });
        } else {
            // Secours : aucune catégorie « Culture » trouvée
            $query->whereIn('type', ['article', 'tradition']);
        }

        if ($epopeeIds->isNotEmpty()) {
            $query->whereDoesntHave('categories', fn ($c) => $c->whereIn('categories.id', $epopeeIds));
        }

        $articles = $query->latest()->paginate(12);

        return view('pages.culture.index', compact('articles'));
    }

    /** Identifiants des catégories « Culture » (slug « culture », « culture-et-art », …). */
    private function cultureCategoryIds()
    {
        return Category::where('slug', 'like', 'culture%')->pluck('id');
    }

    /** Identifiants de la catégorie « Épopée » (avec ou sans accent). */
    private function epopeeCategoryIds()
    {
        return Category::where('slug', 'like', 'epopee%')
            ->orWhereIn('nom', ['Épopée', 'Epopée'])
            ->pluck('id');
    }

    /**
     * ✅ Traditions corrigée
     */
    public function traditions()
    {
        $articles = Article::with(['medias', 'categories'])
            ->where('type', 'tradition')
            ->where('statut', 'publié') // ✅ accent
            ->latest()
            ->get();

        $galleryMedia = Media::where('type', 'image')
            ->latest()
            ->limit(5)
            ->get();

        return view('pages.culture.traditions', compact('articles', 'galleryMedia'));
    }

    /**
     * ✅ Patrimoine corrigée
     */
        public function patrimoine()
{
    // Rubrique Épopée : uniquement les articles de la catégorie « Épopée »
    $epopeeIds = $this->epopeeCategoryIds();

    $query = Article::with(['medias', 'categories'])
        ->where('statut', 'publié');

    if ($epopeeIds->isNotEmpty()) {
        $query->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $epopeeIds));
    } else {
        // Secours : aucune catégorie « Épopée » trouvée
        $query->where('type', 'patrimoine');
    }

    $patrimoines = $query->latest()->get();

    return view('pages.culture.patrimoine', compact('patrimoines'));
}

    /**
     * ✅ show() article individuel corrigé
     */
    public function show($slug)
    {
        $article = Article::with([
                'medias', 'categories', 'tags', 'user',
                'comments' => fn ($q) => $q->where('statut', 'approuvé')
                    ->with('user:id,name,avatar')
                    ->latest(),
            ])
            ->where('slug', $slug)
            ->where('statut', 'publié')
            ->firstOrFail();

        $article->increment('nb_vues');

        $relatedArticles = Article::with(['medias', 'categories'])
            ->where('id', '!=', $article->id)
            ->where('statut', 'publié')
            ->whereHas('categories', fn ($q) => $q->whereIn('id', $article->categories->pluck('id')))
            ->limit(3)
            ->get();

        return view('pages.culture.article', compact('article', 'relatedArticles'));
    }
}