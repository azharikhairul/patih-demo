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
        // 1. Tabel Bab / Seksi Pedoman (Sections)
        Schema::create('inspection_sections', function (Blueprint $table) {
            $table->string('id')->primary(); // e.g. sec-anatomi, sec-4-1
            $table->string('title');
            $table->text('desc')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        // 2. Tabel Kelompok Modul Pemeriksaan (Modules)
        Schema::create('inspection_modules', function (Blueprint $table) {
            $table->string('id')->primary(); // e.g. mod-anat, mod-4-1-1
            $table->string('section_id');
            $table->string('code'); // e.g. MODUL ANATOMI, MODUL 4.1.1
            $table->string('title');
            $table->text('desc')->nullable();
            $table->boolean('active')->default(true);
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->foreign('section_id')
                ->references('id')
                ->on('inspection_sections')
                ->onDelete('cascade');
        });

        // 3. Tabel Butir Kriteria Aturan Pemeriksaan Resmi BPS (Rules)
        Schema::create('inspection_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_code')->unique(); // e.g. ANAT-01, 4.1.1.a
            $table->string('module_id');
            $table->string('title');
            $table->string('category');
            $table->text('rule_detail')->nullable();
            $table->text('ketentuan_standard')->nullable();
            $table->string('evidence_type')->default('general');
            $table->string('evaluation_domain')->default('general');
            $table->string('evaluation_mode')->default('text'); // text, vision, hybrid
            $table->string('evaluation_type')->default('structure');
            $table->string('scope')->default('document');
            $table->json('applicable_page_types')->nullable();
            $table->json('applicable_objects')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('has_evaluator')->default(false);
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->foreign('module_id')
                ->references('id')
                ->on('inspection_modules')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_rules');
        Schema::dropIfExists('inspection_modules');
        Schema::dropIfExists('inspection_sections');
    }
};
