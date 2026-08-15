<?php

namespace App\Http\Controllers\Front;

use App\Helpers\JumbotronHelper;
use App\Http\Controllers\Controller;
use App\Models\FooterSetting;
use App\Models\HomeSetting;
use App\Models\Insight;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function home()
    {
        $page = Cache::remember('home_page_model', 3600, function () {
            return Page::where('slug', 'home')->active()->first();
        });

        $homeSetting = HomeSetting::getInstance();
        $footerSetting = FooterSetting::getInstance();

        $services = Cache::remember('home_services_list', 3600, function () {
            return Service::active()->topLevel()->ordered()->select('id', 'title', 'slug', 'description')->take(6)->get();
        });

        $why_choose_us = Cache::remember('home_why_choose_us', 3600, function () {
            return DB::table('about_why_choose_us')
                ->select('id', 'title', 'description', 'icon')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'asc')
                ->take(4)
                ->get();
        });

        $industries = Cache::remember('home_industries_list', 3600, function () {
            return DB::table('industries')
                ->select('id', 'name', 'slug', 'svg_icon')
                ->where('status', 'active')
                ->orderBy('sort_order', 'asc')
                ->take(4)
                ->get();
        });

        $jumbotrons = JumbotronHelper::getSlides('home');

        $insights = Cache::remember('home_insights_list', 3600, function () {
            return Insight::where('status', 'published')
                ->where('is_active', true)
                ->select('id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'published_at')
                ->orderBy('published_at', 'desc')
                ->take(3)
                ->get();
        });

        $stats = $homeSetting->statistics ?? [];

        return view('new.home', compact('page', 'homeSetting', 'footerSetting', 'stats', 'services', 'why_choose_us', 'industries', 'jumbotrons', 'insights'));
    }
}
