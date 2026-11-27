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
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            $table->string('usage_pool', 20)->default('both')->after('key_alias')->index();
            $table->string('project_group', 50)->default('default')->after('usage_pool')->index();
            $table->string('key_hash', 64)->nullable()->after('api_key')->index();
        });

        // Pastikan seluruh kunci lama memiliki default 'both', 'default', dan hash kunci yang aman
        \Illuminate\Support\Facades\DB::table('gemini_api_keys')->get()->each(function ($key) {
            \Illuminate\Support\Facades\DB::table('gemini_api_keys')
                ->where('id', $key->id)
                ->update([
                    'usage_pool' => empty($key->usage_pool) ? 'both' : $key->usage_pool,
                    'project_group' => empty($key->project_group) ? 'default' : $key->project_group,
                ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            $table->dropColumn(['usage_pool', 'project_group', 'key_hash']);
        });
    }
};
