<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    /**
     * Page d'accueil avec slider et 10 derniers articles par catégorie
     */
    public function index()
    {
        // Articles en vedette pour le slider (5 derniers featured ou publiés)
        $featuredArticles = Article::with(['medias', 'categories', 'user'])
            ->where('statut', 'publié')
            ->where(function($q) {
                $q->where('type', 'featured')
                  ->orWhereHas('categories', function($query) {
                      $query->where('nom', 'À la une');
                  });
            })
            ->latest()
            ->limit(5)
            ->get();

        // Si pas assez d'articles featured, prendre les plus récents
        if ($featuredArticles->count() < 5) {
            $featuredArticles = Article::with(['medias', 'categories', 'user'])
                ->where('statut', 'publié')
                ->latest()
                ->limit(5)
                ->get();
        }

        // Toutes les catégories avec comptage
        $categories = Category::withCount(['articles' => function($q) {
                $q->where('statut', 'publié');
            }])
            ->orderBy('nom')
            ->get();

        // 10 derniers articles par catégorie
        $articlesByCategory = [];
        foreach ($categories as $category) {
            $articlesByCategory[$category->id] = Article::with(['medias', 'categories', 'user'])
                ->where('statut', 'publié')
                ->whereHas('categories', function($q) use ($category) {
                    $q->where('categories.id', $category->id);
                })
                ->latest()
                ->limit(10)
                ->get();
        }

// Onglet « Tout » : les 3 derniers articles publiés, toutes catégories confondues
$latestArticles = Article::with(['medias', 'categories', 'user'])
    ->where('statut', 'publié')
    ->latest()
    ->limit(3)
    ->get();

$totalArticles = Article::where('statut', 'publié')->count();

// Cartes « Dernières actualités » : 4 derniers articles hors ceux du slider
$heroIds = $featuredArticles->take(4)->pluck('id');
$dernieres = Article::with(['medias', 'categories'])
    ->where('statut', 'publié')
    ->whereNotIn('id', $heroIds)
    ->latest()
    ->limit(4)
    ->get();

// Bloc « En continu » : les 6 derniers articles publiés, avec leur heure
$enContinu = Article::with(['categories'])
    ->where('statut', 'publié')
    ->latest()
    ->limit(6)
    ->get();

// Bloc « Nos vidéos » : les 3 dernières vidéos
$videosRecentes = \App\Models\Media::where('type', 'video')->latest()->limit(3)->get();

        return view('pages.accueil', compact(
    'featuredArticles', 'categories', 'articlesByCategory',
    'dernieres', 'enContinu', 'videosRecentes'
));
    }


    /**
     * Page de toutes les actualités, avec filtre catégorie optionnel (?category=ID)
     */
    public function actualites(Request $request)
    {
        $query = Article::with(['medias', 'categories', 'user'])
            ->where('statut', 'publié');

        if ($request->filled('category')) {
            $categoryId = $request->query('category');
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

                if ($request->filled('search')) {
            $search = $request->query('search');
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $like) {
                $q->where('titre', $like, "%{$search}%")
                ->orWhere('extrait', $like, "%{$search}%");
            });
        }

        $articles = $query->latest()->paginate(12)->withQueryString();

        $categories = Category::withCount(['articles' => function($q) {
                $q->where('statut', 'publié');
            }])
            ->orderBy('nom')
            ->get();

        $activeCategory = $request->filled('category')
            ? $categories->firstWhere('id', (int) $request->query('category'))
            : null;

        return view('pages.actualites', compact('articles', 'categories', 'activeCategory'));
    }
}