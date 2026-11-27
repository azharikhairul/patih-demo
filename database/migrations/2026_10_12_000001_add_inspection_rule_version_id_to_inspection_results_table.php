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
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->foreignId('inspection_rule_version_id')
                ->nullable()
                ->after('document_version_id')
                ->constrained('inspection_rule_versions')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->dropForeign(['inspection_rule_version_id']);
            $table->dropColumn('inspection_rule_version_id');
        });
    }
};
