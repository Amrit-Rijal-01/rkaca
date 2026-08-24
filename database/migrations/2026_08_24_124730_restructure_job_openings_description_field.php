<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('job_openings', function (Blueprint $table) {
            $table->text('description')->nullable()->after('location');
        });

        Schema::table('job_openings', function (Blueprint $table) {
            $table->dropColumn([
                'overview',
                'responsibilities',
                'requirements',
                'benefits',
                'salary_min',
                'salary_max',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_openings', function (Blueprint $table) {
            $table->text('overview')->after('job_type');
            $table->text('responsibilities')->after('overview');
            $table->text('requirements')->after('responsibilities');
            $table->text('benefits')->nullable()->after('requirements');
            $table->decimal('salary_min', 10, 2)->nullable()->after('category');
            $table->decimal('salary_max', 10, 2)->nullable()->after('salary_min');
        });

        Schema::table('job_openings', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
