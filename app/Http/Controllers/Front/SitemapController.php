<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Event;
use App\Models\HtmlPage;
use App\Models\Industry;
use App\Models\Insight;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;

class SitemapController extends Controller
{
    public function index()
    {
        // ponytail: uncached DB reads are fine up to a few hundred URLs; add Cache::remember + invalidation if it grows.
        $entries = [];

        foreach ([
            'home',
            'about',
            'ourteam',
            'services',
            'industries',
            'insights',
            'events',
            'offices',
            'blogs',
            'careers',
            'contact',
            'consultation',
            'other.index',
        ] as $routeName) {
            $entries[route($routeName)] = null;
        }

        $addModelUrls = function ($rows, string $routeName) use (&$entries): void {
            foreach ($rows as $row) {
                $entries[route($routeName, $row->slug)] = $row->updated_at?->toAtomString();
            }
        };

        $addModelUrls(Service::active()->select('slug', 'updated_at')->get(), 'serviceDetails');
        $addModelUrls(Industry::active()->select('slug', 'updated_at')->get(), 'industryDetails');
        $addModelUrls(Post::published()->select('slug', 'updated_at')->get(), 'blog.detail');
        $addModelUrls(Insight::published()->select('slug', 'updated_at')->get(), 'insights.detail');
        $addModelUrls(Event::active()->select('slug', 'updated_at')->get(), 'events.show');
        $addModelUrls(Download::where('is_active', true)->select('slug', 'updated_at')->get(), 'other.download');
        $addModelUrls(
            HtmlPage::where('is_active', true)->where('no_index', false)->select('slug', 'updated_at')->get(),
            'other.show'
        );

        foreach (Page::active()->select('slug', 'updated_at')->get() as $page) {
            $loc = route('pages.show', $page->slug);
            if (! array_key_exists($loc, $entries)) {
                $entries[$loc] = $page->updated_at?->toAtomString();
            }
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($entries as $loc => $lastmod) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            if ($lastmod) {
                $xml[] = '    <lastmod>'.htmlspecialchars($lastmod, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</lastmod>';
            }
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /storage/other-pages/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
