<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CookieAuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\MediaController;

use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\CommandeAdminController;
use App\Http\Controllers\Api\FedaPayWebhookController;

use App\Http\Controllers\Api\PubliciteController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Routes publiques
    |--------------------------------------------------------------------------
    */
   Route::post('/login',    [CookieAuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/register', [UserController::class, 'store'])->middleware('throttle:register');
    Route::post('/logout',   [CookieAuthController::class, 'logout'])->middleware('throttle:logout');
    Route::post('/refresh', [CookieAuthController::class, 'refresh']);
Route::post('/webhooks/fedapay', [FedaPayWebhookController::class, 'handle']);

    // publique : doit aussi effacer le cookie quand le JWT est déjà expiré
 Route::middleware(['auth.optional', 'throttle:public-api'])->group(function () {
        Route::get('/articles', [ArticleController::class, 'index']);
        Route::get('/articles/{article}', [ArticleController::class, 'show']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::get('/tags', [TagController::class, 'index']);
        Route::get('/tags/{tag}', [TagController::class, 'show']);
        Route::get('/media', [MediaController::class, 'index']);
        Route::get('/media/{media}', [MediaController::class, 'show']);
    });

    /*
    |--------------------------------------------------------------------------
    | Authentifié — tout rôle (visiteur, contributeur, admin)
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:api')->group(function () {

        Route::get('/me', [CookieAuthController::class, 'me']);
                Route::put('/profile', [UserController::class, 'updateProfile']);

        // Interactions ouvertes à tout compte ACTIF : « role » revérifie le statut (banni/inactif = refusé)
        Route::middleware(['role:visiteur,contributeur,admin', 'throttle:30,1'])->group(function () {
            Route::post('/articles/{article}/like', [LikeController::class, 'toggle']);
            Route::get('/articles/{article}/like', [LikeController::class, 'status']);
            Route::post('/articles/{article}/comments', [CommentController::class, 'store'])
                ->middleware('throttle:5,1');
        });

        /*

        /*
        |----------------------------------------------------------------
        | Contributeur + Admin — création/gestion de contenu
        |----------------------------------------------------------------
        */
        Route::middleware('role:contributeur,admin')->group(function () {
            Route::post('/articles', [ArticleController::class, 'store']);
            Route::put('/articles/{article}', [ArticleController::class, 'update']);
            Route::delete('/articles/{article}', [ArticleController::class, 'destroy']);

            Route::post('/media', [MediaController::class, 'store']);
            Route::post('/media/external', [MediaController::class, 'storeExternal']);
            Route::put('/media/{media}', [MediaController::class, 'update']);
            Route::delete('/media/{media}', [MediaController::class, 'destroy']);
        });

        /*
        |----------------------------------------------------------------
        | Admin uniquement — administration
        |----------------------------------------------------------------
        */
        Route::middleware('role:admin')->group(function () {


Route::get('/publicites', [PubliciteController::class, 'index']);
Route::post('/publicites', [PubliciteController::class, 'store']);
Route::post('/publicites/{publicite}', [PubliciteController::class, 'update']); // multipart : POST
Route::delete('/publicites/{publicite}', [PubliciteController::class, 'destroy']);
            // ✅ users : la faille de tout à l'heure est ici bouchée
            Route::get('/users/stats', [UserController::class, 'stats']);
            Route::apiResource('users', UserController::class)->except(['store']);
            Route::post('/users', [UserController::class, 'adminStore']); // ✅ création admin

            Route::post('/categories', [CategoryController::class, 'store']);
            Route::put('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

            Route::post('/tags', [TagController::class, 'store']);
            Route::put('/tags/{tag}', [TagController::class, 'update']);
            Route::delete('/tags/{tag}', [TagController::class, 'destroy']);

Route::get('/produits', [ProduitController::class, 'index']);
Route::post('/produits', [ProduitController::class, 'store']);
Route::post('/produits/{produit}', [ProduitController::class, 'update']);   // multipart : POST
Route::delete('/produits/{produit}', [ProduitController::class, 'destroy']);

Route::get('/commandes', [CommandeAdminController::class, 'index']);
Route::put('/commandes/{commande}', [CommandeAdminController::class, 'update']);


            // Modération des commentaires
            Route::apiResource('comments', CommentController::class)
                ->only(['index', 'show', 'update', 'destroy']);
        });
    });
});
