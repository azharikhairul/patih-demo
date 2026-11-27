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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('doc_code')->unique()->comment('Kode dokumen unik, contoh: DOC-2026-001');
            $table->string('judul')->comment('Judul publikasi');
            $table->string('keterangan')->nullable()->comment('Catatan tambahan dari pengaju');

            // Informasi file aktif (versi terakhir)
            $table->string('nama_file')->comment('Nama file asli yang diupload');
            $table->string('path_file')->comment('Path penyimpanan di storage');
            $table->unsignedBigInteger('file_size')->comment('Ukuran file dalam bytes');
            $table->string('mime_type')->default('application/pdf');
            $table->unsignedInteger('jumlah_halaman')->nullable()->comment('Jumlah halaman PDF, diisi setelah processing');

            // Versioning
            $table->unsignedInteger('versi')->default(1)->comment('Nomor versi saat ini');

            // Status dokumen dalam alur pemeriksaan
            $table->enum('status', [
                'menunggu_pemeriksaan',
                'sedang_diperiksa',
                'perlu_perbaikan',
                'selesai',
            ])->default('menunggu_pemeriksaan');

            // Relasi ke user
            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->cascadeOnDelete()
                ->comment('User yang mengupload dokumen');

            $table->timestamps();

            // Index untuk pencarian dan filter
            $table->index('status');
            $table->index('uploaded_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
