<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\HtmlPage;
use Illuminate\Support\Facades\Storage;

class HtmlPageController extends Controller
{
    public function show(string $slug)
    {
        $page = $this->findActivePage($slug);

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: $page->description,
            'url' => route('other.show', $page->slug),
            'image' => $page->og_image_url,
            'datePublished' => $page->created_at?->toAtomString(),
            'dateModified' => $page->updated_at?->toAtomString(),
        ], fn ($value) => filled($value));

        $jsonLd = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

        return view('front.html-page', compact('page', 'jsonLd'));
    }

    public function frame(string $slug)
    {
        $page = $this->findActivePage($slug);

        $headers = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Link' => '<'.route('other.show', $page->slug).'>; rel="canonical"',
        ];

        if ($page->no_index) {
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }

        return response(Storage::disk('public')->get($page->file_path), 200, $headers);
    }

    private function findActivePage(string $slug): HtmlPage
    {
        $page = HtmlPage::where('slug', $slug)->where('is_active', true)->firstOrFail();

        abort_unless(Storage::disk('public')->exists($page->file_path), 404);

        return $page;
    }
}
