<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CultureController;
use App\Http\Controllers\Web\InterviewController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\InteractionController;
use App\Http\Controllers\Web\MediaController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\ContributionController;
use App\Http\Controllers\Web\BoutiqueController;
use App\Http\Controllers\Web\PanierController;
use App\Http\Controllers\Web\CommandeController;

use App\Http\Controllers\Web\PubliciteClicController;
use App\Http\Controllers\Web\SitemapController;

/*
|--------------------------------------------------------------------------
| Routes Web - Je Suis Béninois
|--------------------------------------------------------------------------
|
| Ces routes servent uniquement les pages Blade.
| L'authentification est gérée par JWT via l'API.
|
*/


/*
|--------------------------------------------------------------------------
| Pages publiques
|--------------------------------------------------------------------------
*/

// Page d'accueil
Route::get('/', [HomeController::class, 'index'])
    ->name('home');

// Plan du site pour les moteurs de recherche
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Actualités
Route::get('/actualites', [HomeController::class, 'actualites'])
    ->name('actualites');

// Galerie
Route::get('/galerie', [MediaController::class, 'index'])
    ->name('galerie');

// Contact
Route::get('/contact', [ContactController::class, 'index'])
    ->name('contact');

Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('contact.store');

// Financer
Route::view('/financer', 'pages.financer')
    ->name('financer');

// Pages Culture & Patrimoine
Route::prefix('culture')
    ->name('culture.')
    ->group(function () {

        Route::get('/', [CultureController::class, 'index'])
            ->name('index');

        Route::get('/traditions', [CultureController::class, 'traditions'])
            ->name('traditions');

        Route::get('/patrimoine', [CultureController::class, 'patrimoine'])
            ->name('patrimoine');

        Route::get('/article/{slug}', [CultureController::class, 'show'])
            ->name('article');
    });


// Interviews
Route::prefix('interviews')
    ->name('interviews.')
    ->group(function () {

        Route::get('/', [InterviewController::class, 'index'])
            ->name('index');

        Route::get('/{slug}', [InterviewController::class, 'show'])
            ->name('show');
    });

Route::get('/pub/{publicite}/clic', [PubliciteClicController::class, 'clic'])
    ->middleware('throttle:pub-clic')
    ->name('publicite.clic');

// ── Boutique ──
Route::get('/boutique', [BoutiqueController::class, 'index'])->name('boutique.index');
Route::get('/boutique/{produit:slug}', [BoutiqueController::class, 'show'])->name('boutique.show');

Route::get('/panier', [PanierController::class, 'index'])->name('panier.index');
Route::post('/panier/ajouter', [PanierController::class, 'ajouter'])->name('panier.ajouter');
Route::post('/panier/modifier', [PanierController::class, 'modifier'])->name('panier.modifier');
Route::post('/panier/retirer', [PanierController::class, 'retirer'])->name('panier.retirer');

Route::get('/commande', [CommandeController::class, 'create'])->name('commande.create');
Route::post('/commande', [CommandeController::class, 'store'])
    ->middleware('throttle:commande')->name('commande.store');
Route::get('/commande/{numero}', [CommandeController::class, 'retour'])
    ->middleware('throttle:commande-suivi')->name('commande.retour');
Route::post('/commande/{numero}/payer', [CommandeController::class, 'payer'])
    ->middleware('throttle:commande')->name('commande.payer');

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
|
| Le login réel est effectué par :
|
| POST /api/v1/login
|
| Cette route redirige simplement vers l'accueil.
|
*/
Route::get('/login', [AuthController::class, 'login'])
    ->name('login');

Route::get('/register', [AuthController::class, 'register'])
    ->name('register');


/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
|
| La vérification JWT est faite côté JavaScript avec :
|
| GET /api/v1/me
|
| Authorization: Bearer TOKEN
|
*/

Route::prefix('dashboard')
    ->name('dashboard.')
    ->middleware(['auth:api', 'role:admin'])
    ->group(function () {

        Route::get('/', [DashboardController::class, 'index'])
            ->name('index');

        Route::get('/articles', [DashboardController::class, 'articles'])
            ->name('articles');

        Route::get('/categories', [DashboardController::class, 'categories'])
            ->name('categories');


        Route::get('/media', [DashboardController::class, 'media'])
            ->name('media');

        Route::get('/stats', [DashboardController::class, 'stats'])
            ->name('stats');

        Route::get('/users', [DashboardController::class, 'users'])
            ->name('users');
Route::get('/publicites', [DashboardController::class, 'publicites'])
    ->name('publicites');
Route::get('/produits', [DashboardController::class, 'produits'])->name('produits');
Route::get('/commandes', [DashboardController::class, 'commandes'])->name('commandes');



    });


Route::get('/contribution', [ContributionController::class, 'index'])
    ->middleware(['auth:api', 'role:contributeur'])
    ->name('contribution.index');