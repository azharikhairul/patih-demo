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
        Schema::table('document_versions', function (Blueprint $table) {
            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('uploaded_by')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Backfill dari riwayat pemeriksaan (inspection_runs) jika ada
        try {
            DB::statement('
                UPDATE document_versions dv
                INNER JOIN (
                    SELECT document_version_id, user_id
                    FROM inspection_runs
                    WHERE user_id IS NOT NULL
                    ORDER BY id DESC
                ) ir ON ir.document_version_id = dv.id
                SET dv.reviewed_by = ir.user_id
                WHERE dv.reviewed_by IS NULL
            ');
        } catch (\Throwable $e) {
            // Ignore if inspection_runs has different structure in test
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn('reviewed_by');
        });
    }
};
