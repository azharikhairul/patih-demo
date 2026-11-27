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
            $table->unsignedInteger('priority')->default(1)->after('key_alias')->index();
        });

        // Set initial priority based on existing IDs
        $keys = \Illuminate\Support\Facades\DB::table('gemini_api_keys')->orderBy('id')->get();
        $p = 1;
        foreach ($keys as $key) {
            \Illuminate\Support\Facades\DB::table('gemini_api_keys')->where('id', $key->id)->update(['priority' => $p++]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            $table->dropColumn('priority');
        });
    }
};
