<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('insights', function (Blueprint $table) {
            $table->string('pdf_file')->nullable()->after('content');
            $table->longText('content')->nullable()->change();
        });

        DB::table('insights')->select('id', 'content')->get()->each(function ($row) {
            if ($row->content && str_ends_with(strtolower(trim($row->content)), '.pdf')) {
                DB::table('insights')->where('id', $row->id)->update([
                    'pdf_file' => trim($row->content),
                    'content' => null,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('insights')->select('id', 'content', 'pdf_file')->get()->each(function ($row) {
            if ($row->pdf_file && empty($row->content)) {
                DB::table('insights')->where('id', $row->id)->update([
                    'content' => $row->pdf_file,
                ]);
            } elseif ($row->content === null) {
                DB::table('insights')->where('id', $row->id)->update([
                    'content' => '',
                ]);
            }
        });

        Schema::table('insights', function (Blueprint $table) {
            $table->longText('content')->nullable(false)->change();
            $table->dropColumn('pdf_file');
        });
    }
};
