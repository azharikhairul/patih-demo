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
        Schema::table('document_versions', function (Blueprint $table) {
            $table->enum('preprocessing_status', [
                'pending',
                'processing',
                'ready',
                'failed',
                'cancelled',
            ])->default('pending')->after('status')->comment('Status background preprocessing dokumen');

            $table->unsignedTinyInteger('preprocessing_progress')->default(0)->after('preprocessing_status')->comment('Progres persiapan dokumen 0-100');
            $table->string('preprocessing_stage', 100)->nullable()->after('preprocessing_progress')->comment('Tahapan persiapan yang sedang berlangsung');
            $table->text('preprocessing_error')->nullable()->after('preprocessing_stage')->comment('Pesan error jika preprocessing gagal');
            $table->timestamp('preprocessing_started_at')->nullable()->after('preprocessing_error');
            $table->timestamp('preprocessing_completed_at')->nullable()->after('preprocessing_started_at');
            $table->string('processor_version', 50)->nullable()->after('preprocessing_completed_at')->comment('Versi PdfProcessorService saat preprocessing');
            $table->string('structure_version', 50)->nullable()->after('processor_version')->comment('Versi PublicationStructureService saat preprocessing');
            $table->boolean('cancel_requested')->default(false)->after('structure_version')->comment('Flag pembatalan background job preprocessing');

            $table->index(['document_id', 'preprocessing_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropIndex(['document_id', 'preprocessing_status']);
            $table->dropColumn([
                'preprocessing_status',
                'preprocessing_progress',
                'preprocessing_stage',
                'preprocessing_error',
                'preprocessing_started_at',
                'preprocessing_completed_at',
                'processor_version',
                'structure_version',
                'cancel_requested',
            ]);
        });
    }
};
