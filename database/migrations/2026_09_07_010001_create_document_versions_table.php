<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel document_versions menyimpan riwayat semua versi yang pernah diupload.
     * Setiap kali pengaju mengunggah revisi, versi baru ditambahkan ke sini.
     */
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->constrained('documents')
                ->cascadeOnDelete();

            $table->unsignedInteger('versi')->comment('Nomor versi: 1, 2, 3, ...');
            $table->string('nama_file')->comment('Nama file asli');
            $table->string('path_file')->comment('Path penyimpanan di storage');
            $table->unsignedBigInteger('file_size')->comment('Ukuran file dalam bytes');
            $table->string('mime_type')->default('application/pdf');
            $table->unsignedInteger('jumlah_halaman')->nullable();
            $table->text('keterangan')->nullable()->comment('Catatan perubahan versi ini');

            $table->enum('status', [
                'menunggu_pemeriksaan',
                'sedang_diperiksa',
                'perlu_perbaikan',
                'selesai',
            ])->default('menunggu_pemeriksaan');

            $table->string('catatan_reviewer')->nullable()->comment('Catatan dari reviewer/pemeriksa');

            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['document_id', 'versi']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
