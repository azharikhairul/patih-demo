<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan:
     * - evidence_data (JSON) pada inspection_results: menyimpan koordinat bounding box
     *   dan informasi evidence aktual dari AI/PDF processing.
     * - file_hash pada document_versions: untuk mendeteksi apakah file benar-benar berbeda
     *   antar revisi sehingga cache inspection dapat dikelola dengan benar.
     * - page_type pada inspection_results: menyimpan tipe halaman yang diperiksa.
     */
    public function up(): void
    {
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->json('evidence_data')->nullable()->after('evidence_type')
                ->comment('Array koordinat bounding box dan evidence detail [{x, y, width, height, page, text}]');
            $table->string('page_type', 50)->nullable()->after('halaman')
                ->comment('Tipe halaman: cover_front, catalog, content_table, etc.');
            $table->string('ai_provider', 30)->nullable()->after('catatan_ai')
                ->comment('Provider AI yang melakukan pemeriksaan: qwen_text, qwen_vision, deterministic');
            $table->float('confidence')->nullable()->after('status')
                ->comment('Tingkat keyakinan AI terhadap temuan (0.0 - 1.0)');
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->string('file_hash', 64)->nullable()->after('mime_type')
                ->comment('SHA-256 hash file untuk mendeteksi perubahan antar revisi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inspection_results', function (Blueprint $table) {
            $table->dropColumn(['evidence_data', 'page_type', 'ai_provider', 'confidence']);
        });

        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropColumn('file_hash');
        });
    }
};
