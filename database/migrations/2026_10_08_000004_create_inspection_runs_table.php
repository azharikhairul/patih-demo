<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel inspection_runs menyimpan status eksekusi background pemeriksaan
     * (queued → processing → waiting_for_key → completed / failed / cancelled).
     * Hasil temuan tetap disimpan di inspection_results (skema tidak diubah).
     */
    public function up(): void
    {
        Schema::create('inspection_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('document_version_id')->constrained('document_versions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status', 32)->default('queued');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('current_stage')->nullable();
            $table->unsignedInteger('pages_processed')->default(0);
            $table->unsignedInteger('total_pages')->default(0);
            $table->unsignedInteger('findings_count')->nullable();

            $table->boolean('cancel_requested')->default(false);
            $table->text('error_message')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('heartbeat_at')->nullable();
            $table->timestamps();

            $table->index(['document_version_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_runs');
    }
};
