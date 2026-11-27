<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Perlebar panjang kolom rule_code pada inspection_results dan inspection_rule_versions
     * menjadi VARCHAR(100) agar konsisten dan memadai untuk seluruh kode aturan,
     * termasuk aturan kustom atau modul dinamis.
     */
    public function up(): void
    {
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->string('rule_code', 100)->change();
        });

        Schema::table('inspection_rule_versions', function (Blueprint $table) {
            $table->string('rule_code', 100)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->string('rule_code', 20)->change();
        });

        Schema::table('inspection_rule_versions', function (Blueprint $table) {
            $table->string('rule_code', 50)->change();
        });
    }
};
