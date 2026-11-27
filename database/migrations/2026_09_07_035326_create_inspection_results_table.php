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
        Schema::create('inspection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->string('rule_code', 20); // e.g., '4.1.1'
            $table->string('title');
            $table->string('category');
            $table->string('status', 50); // Sesuai, Tidak Sesuai, Verifikasi
            $table->string('rule_detail')->nullable();
            $table->integer('halaman')->nullable();
            $table->text('ketentuan_standard')->nullable();
            $table->text('temuan_sistem')->nullable();
            $table->text('catatan_ai')->nullable();
            $table->string('evidence_type', 50)->nullable(); // margin, font, paper, orientation, dll.
            $table->boolean('is_verified')->default(false);
            $table->text('catatan_petugas')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_results');
    }
};
