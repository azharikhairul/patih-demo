<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Additive enhancement to inspection_rules to support dynamic rules,
     * instructions for AI, multi-source provenance, and severity levels.
     */
    public function up(): void
    {
        Schema::table('inspection_rules', function (Blueprint $table) {
            // Deskripsi dan instruksi AI
            $table->text('description')->nullable()->after('title');
            $table->text('instruction')->nullable()->after('ketentuan_standard');
            $table->json('instruction_data')->nullable()->after('instruction');

            // Provenance / Sumber aturan
            $table->string('source', 50)->default('pedoman_bps')->after('instruction_data');
            $table->string('source_reference', 255)->nullable()->after('source');

            // Tipe pemeriksaan (text, visual, text_visual)
            $table->string('inspection_type', 30)->default('text')->after('source_reference');

            // Tingkat kepentingan / severity (info, warning, error, critical)
            $table->string('severity', 30)->default('warning')->after('scope');

            // Status siklus aturan (draft, published, archived)
            $table->string('status', 30)->default('published')->after('active');

            // Nomor versi aturan (dimulai dari 1)
            $table->unsignedInteger('version')->default(1)->after('status');

            // Penanda aturan custom admin vs 167 pedoman BPS awal
            $table->boolean('is_custom')->default(false)->after('has_evaluator');

            // Pencatat admin pembuat & pengubah
            $table->foreignId('created_by')->nullable()->after('is_custom')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();

            // Soft deletes untuk arsip aturan
            $table->softDeletes()->after('updated_at');

            // module_id dijadikan nullable agar aturan kustom tidak wajib terikat modul baku
            $table->string('module_id')->nullable()->change();
        });

        // Migrasi data 167 aturan existing agar memiliki metadata dinamis yang jujur dan lengkap
        $now = now();
        $rules = DB::table('inspection_rules')->get();

        foreach ($rules as $r) {
            $mode = $r->evaluation_mode ?? 'text';
            $inspType = match ($mode) {
                'vision' => 'visual',
                'hybrid' => 'text_visual',
                default => 'text',
            };

            $instructionData = [
                'what_to_check' => $r->title,
                'criteria' => $r->ketentuan_standard ?: $r->rule_detail,
                'target_scope' => $r->scope ?? 'document',
                'condition_compliant' => 'Sesuai dengan ' . ($r->ketentuan_standard ?: $r->rule_detail),
                'condition_non_compliant' => 'Tidak memenuhi ' . ($r->ketentuan_standard ?: $r->rule_detail),
                'condition_verification' => 'Perlu verifikasi oleh reviewer',
                'evidence_required' => $r->evidence_type ?: 'general',
                'recommendation_template' => 'Sesuaikan dengan pedoman: ' . ($r->ketentuan_standard ?: $r->rule_detail),
            ];

            DB::table('inspection_rules')
                ->where('id', $r->id)
                ->update([
                    'description' => $r->rule_detail,
                    'instruction' => $r->ketentuan_standard ?: $r->rule_detail,
                    'instruction_data' => json_encode($instructionData),
                    'source' => 'pedoman_bps',
                    'source_reference' => 'Pedoman Pembuatan Publikasi BPS 2023 Bab 4',
                    'inspection_type' => $inspType,
                    'severity' => 'warning',
                    'status' => 'published',
                    'version' => 1,
                    'is_custom' => false,
                    'updated_at' => $r->updated_at ?? $now,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inspection_rules', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            $table->dropColumn([
                'description',
                'instruction',
                'instruction_data',
                'source',
                'source_reference',
                'inspection_type',
                'severity',
                'status',
                'version',
                'is_custom',
                'created_by',
                'updated_by',
                'deleted_at',
            ]);
        });
    }
};
