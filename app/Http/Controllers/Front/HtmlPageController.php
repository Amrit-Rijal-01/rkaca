<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\HtmlPage;
use Illuminate\Support\Facades\Storage;

class HtmlPageController extends Controller
{
    public function show(string $slug)
    {
        $page = HtmlPage::where('slug', $slug)->where('is_active', true)->firstOrFail();

        abort_unless(Storage::disk('public')->exists($page->file_path), 404);

        return view('front.html-page', compact('page'));
    }
}
