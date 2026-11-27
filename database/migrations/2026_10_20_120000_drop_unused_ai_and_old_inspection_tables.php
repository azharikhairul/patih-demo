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
        // 1. Drop foreign key dari inspection_results ke inspection_rule_versions jika ada
        if (Schema::hasTable('inspection_results')) {
            Schema::table('inspection_results', function (Blueprint $table) {
                // Drop FK & column jika ada
                if (Schema::hasColumn('inspection_results', 'inspection_rule_version_id')) {
                    try {
                        $table->dropForeign(['inspection_rule_version_id']);
                    } catch (\Throwable) {}
                    $table->dropColumn('inspection_rule_version_id');
                }
            });
        }

        // 2. Drop tabel aturan dan modul lama yang sudah digantikan oleh PubCheck
        Schema::dropIfExists('inspection_rule_versions');
        Schema::dropIfExists('inspection_rules');
        Schema::dropIfExists('inspection_modules');
        Schema::dropIfExists('inspection_sections');

        // 3. Drop tabel API keys AI (Gemini) yang sudah tidak digunakan
        Schema::dropIfExists('gemini_api_keys');

        // 4. Drop tabel passkeys (fitur security lama yang telah dihapus)
        Schema::dropIfExists('passkeys');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reverse needed as these tables and features are permanently decommissioned
    }
};
