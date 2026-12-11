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
        return view('front.other', [
            'jumbotron' => JumbotronHelper::getJumbotron('other'),
            'downloads' => Download::where('is_active', true)->latest()->get(),
            'htmlPages' => HtmlPage::where('is_active', true)->latest()->get(),
        ]);
    }

    public function show(string $slug)
    {
        $download = Download::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('front.download', compact('download'));
    }
}
