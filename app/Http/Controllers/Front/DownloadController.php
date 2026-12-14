<?php

namespace App\Http\Controllers\Front;

use App\Helpers\JumbotronHelper;
use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\HtmlPage;

class DownloadController extends Controller
{
    public function index()
    {
        $downloads = Download::with('category')->where('is_active', true)->ordered()->get();
        $downloadCategories = $downloads->pluck('category')
            ->filter()
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $hasUncategorizedDownloads = $downloadCategories->isNotEmpty()
            && $downloads->contains(fn (Download $download) => $download->download_category_id === null);

        $htmlPages = HtmlPage::with('category')->where('is_active', true)->ordered()->get();
        $htmlPageCategories = $htmlPages->pluck('category')
            ->filter()
            ->unique('id')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $hasUncategorizedPages = $htmlPageCategories->isNotEmpty()
            && $htmlPages->contains(fn (HtmlPage $page) => $page->html_page_category_id === null);

        return view('front.other', [
            'jumbotron' => JumbotronHelper::getJumbotron('other'),
            'downloads' => $downloads,
            'downloadCategories' => $downloadCategories,
            'hasUncategorizedDownloads' => $hasUncategorizedDownloads,
            'htmlPages' => $htmlPages,
            'htmlPageCategories' => $htmlPageCategories,
            'hasUncategorizedPages' => $hasUncategorizedPages,
        ]);
    }

    public function show(string $slug)
    {
        $download = Download::with('category')->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('front.download', compact('download'));
    }
}
