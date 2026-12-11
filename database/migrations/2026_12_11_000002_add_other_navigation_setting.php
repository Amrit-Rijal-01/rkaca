<?php

use App\Models\NavigationSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Uses the model so the sidebar navigation cache is cleared
    public function up(): void
    {
        NavigationSetting::firstOrCreate(['page_slug' => 'other'], [
            'page_title' => 'Other',
            'route_name' => 'other.index',
            'icon_class' => 'fas fa-folder-open',
            'description' => 'Free downloads, tools and other resources from our team.',
            'tags' => 'Downloads,Tools,Resources',
            'is_active' => true,
            'sort_order' => 100,
        ]);
    }

    public function down(): void
    {
        NavigationSetting::where('page_slug', 'other')->first()?->delete();
    }
};
