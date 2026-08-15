<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\FooterSetting;
use App\Models\HomeSetting;
use App\Models\Industry;
use App\Models\Insight;
use App\Models\NavigationSetting;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SidebarComposer
{
    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $view->with([
            'homeSetting' => HomeSetting::getInstance(),
            'footerSetting' => FooterSetting::getInstance(),
            'navigationItems' => NavigationSetting::getSidebarNavigation(),
            'servicesNavItems' => Cache::remember('sidebar_services_nav', 3600, function () {
                return Service::active()->topLevel()->ordered()->select('id', 'title', 'slug', 'icon', 'parent_id', 'is_sub_service')->take(4)->get();
            }),
            'industriesNavItems' => Cache::remember('sidebar_industries_nav', 3600, function () {
                return Industry::active()->ordered()->select('id', 'name', 'slug', 'icon')->take(4)->get();
            }),
            'postsNavItems' => Cache::remember('sidebar_posts_nav', 3600, function () {
                return Post::published()->select('id', 'title', 'slug', 'published_at')->orderBy('published_at', 'desc')->take(4)->get();
            }),
            'eventsNavItems' => Cache::remember('sidebar_events_nav', 3600, function () {
                return Event::active()->select('id', 'title', 'slug', 'start_date')->orderBy('start_date', 'asc')->take(4)->get();
            }),
            'insightsNavItems' => Cache::remember('sidebar_insights_nav', 3600, function () {
                return Insight::published()->select('id', 'title', 'slug', 'published_at')->orderBy('published_at', 'desc')->take(4)->get();
            }),
        ]);
    }
}
