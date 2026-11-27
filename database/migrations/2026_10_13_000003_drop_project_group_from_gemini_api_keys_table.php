<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Hapus kolom project_group dari tabel gemini_api_keys.
     * Sistem beralih ke pembatasan laju (rate limiting) berbasis identitas API key internal.
     */
    public function up(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (Schema::hasColumn('gemini_api_keys', 'project_group')) {
                $table->dropColumn('project_group');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (!Schema::hasColumn('gemini_api_keys', 'project_group')) {
                $table->string('project_group', 50)->default('default')->after('usage_pool')->index();
            }
        });
    }
};
