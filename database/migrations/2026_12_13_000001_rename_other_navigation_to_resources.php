<?php

use App\Models\NavigationSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Uses the model so the sidebar navigation cache is cleared (setting the title
    // through the query builder would leave the old label cached for an hour).
    public function up(): void
    {
        NavigationSetting::where('page_slug', 'other')->first()?->update(['page_title' => 'Resources']);
    }

    public function down(): void
    {
        NavigationSetting::where('page_slug', 'other')->first()?->update(['page_title' => 'Other']);
    }
};
