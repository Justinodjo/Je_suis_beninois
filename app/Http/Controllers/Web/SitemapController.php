<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /** Plan du site (sitemap.xml) : pages principales + articles publiés. Mis en cache 1 heure. */
    public function index()
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [];

            foreach (['home', 'actualites', 'galerie', 'culture.index', 'culture.traditions',
                      'culture.patrimoine', 'interviews.index', 'boutique.index', 'contact'] as $name) {
                $urls[] = ['loc' => route($name), 'lastmod' => null];
            }

            Article::query()
                ->where('statut', 'publié')
                ->select('id', 'slug', 'type', 'updated_at')
                ->orderByDesc('id')
                ->limit(45000) // une sitemap est limitée à 50 000 URL
                ->get()
                ->each(function (Article $a) use (&$urls) {
                    $urls[] = [
                        'loc'     => $a->type === 'interview'
                            ? route('interviews.show', $a->slug)
                            : route('culture.article', $a->slug),
                        'lastmod' => $a->updated_at?->toAtomString(),
                    ];
                });

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                 . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

            foreach ($urls as $u) {
                $out .= '  <url><loc>' . e($u['loc']) . '</loc>'
                      . ($u['lastmod'] ? '<lastmod>' . e($u['lastmod']) . '</lastmod>' : '')
                      . '</url>' . "\n";
            }

            return $out . '</urlset>' . "\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}