<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tambahkan kembali kolom quota_group (Google Cloud Project reference) pada tabel gemini_api_keys.
     * Sesuai dokumentasi resmi Gemini API, rate limits (RPM, TPM, RPD) ditegakkan di tingkat project.
     * Nilai default adalah 'default' sehingga API key dikelompokkan secara konservatif sampai
     * administrator mengonfirmasikan pemisahannya secara eksplisit.
     */
    public function up(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (!Schema::hasColumn('gemini_api_keys', 'quota_group')) {
                $table->string('quota_group', 50)->default('default')->after('usage_pool')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            if (Schema::hasColumn('gemini_api_keys', 'quota_group')) {
                $table->dropColumn('quota_group');
            }
        });
    }
};
