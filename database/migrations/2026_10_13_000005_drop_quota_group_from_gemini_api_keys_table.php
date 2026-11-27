<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Hapus kolom quota_group dari tabel gemini_api_keys.
     * PATIH menganut kebijakan 1 API Key = 1 Google Project dengan limiter tersendiri.
     */
    public function up(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (Schema::hasColumn('gemini_api_keys', 'quota_group')) {
                $table->dropColumn('quota_group');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (!Schema::hasColumn('gemini_api_keys', 'quota_group')) {
                $table->string('quota_group', 50)->default('default')->after('usage_pool')->index();
            }
        });
    }
};
