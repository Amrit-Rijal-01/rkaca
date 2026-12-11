<?php

use App\Models\Jumbotron;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Default banner for /other; editable under Admin > Jumbotrons
    public function up(): void
    {
        Jumbotron::firstOrCreate(['page_slug' => 'other'], [
            'title' => 'Other Resources',
            'subtitle' => 'Free downloads, tools and other resources from our team.',
            'background_image_url' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?q=80&w=1600&auto=format&fit=crop',
            'is_active' => true,
            'is_multi_slide' => false,
            'slide_order' => 1,
        ]);
    }

    public function down(): void
    {
        Jumbotron::where('page_slug', 'other')->get()->each->delete();
    }
};
