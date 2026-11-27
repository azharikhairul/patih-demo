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
        if (Schema::hasTable('inspection_results') && Schema::hasColumn('inspection_results', 'rule_detail')) {
            Schema::table('inspection_results', function (Blueprint $table) {
                $table->text('rule_detail')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('inspection_results') && Schema::hasColumn('inspection_results', 'rule_detail')) {
            Schema::table('inspection_results', function (Blueprint $table) {
                $table->string('rule_detail', 255)->nullable()->change();
            });
        }
    }
};
