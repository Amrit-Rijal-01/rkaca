<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('html_page_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::table('html_pages', function (Blueprint $table) {
            $table->foreignId('html_page_category_id')
                ->nullable()
                ->after('id')
                ->constrained('html_page_categories')
                ->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0)->after('is_active');
        });

        $ids = DB::table('html_pages')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            DB::table('html_pages')
                ->where('id', $id)
                ->update(['sort_order' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('html_pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('html_page_category_id');
            $table->dropColumn('sort_order');
        });

        Schema::dropIfExists('html_page_categories');
    }
};
