<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 1. Sederhanakan seluruh 33 aturan pemeriksaan berjenis 'text_visual' / 'hybrid' menjadi 'visual' / 'vision'.
     *    Buat snapshot versi baru yang immutable pada inspection_rule_versions untuk menjaga jejak audit.
     * 2. Migrasikan seluruh API key dengan pool 'both' ke status administratif aman 'unassigned' (Perlu penetapan pool).
     */
    public function up(): void
    {
        $now = now();

        // 1. Migrasi Aturan text_visual -> visual
        $hybridRules = DB::table('inspection_rules')
            ->where('inspection_type', 'text_visual')
            ->orWhere('evaluation_mode', 'hybrid')
            ->get();

        $migratedRulesCount = 0;
        foreach ($hybridRules as $rule) {
            $currentVersion = (int) ($rule->version ?? 1);
            $newVersion = $currentVersion + 1;

            DB::table('inspection_rules')
                ->where('id', $rule->id)
                ->update([
                    'inspection_type' => 'visual',
                    'evaluation_mode' => 'vision',
                    'version' => $newVersion,
                    'updated_at' => $now,
                ]);

            // Ambil snapshot data aturan terkini
            $freshRule = DB::table('inspection_rules')->where('id', $rule->id)->first();

            DB::table('inspection_rule_versions')->insert([
                'inspection_rule_id' => $rule->id,
                'version' => $newVersion,
                'rule_code' => $rule->rule_code,
                'title' => $rule->title,
                'description' => $rule->description ?? $rule->rule_detail,
                'instruction' => $rule->instruction ?? $rule->ketentuan_standard,
                'instruction_data' => $rule->instruction_data,
                'source' => $rule->source ?? 'pedoman_bps',
                'source_reference' => $rule->source_reference,
                'inspection_type' => 'visual',
                'scope' => $rule->scope ?? 'document',
                'category' => $rule->category ?? 'Format & Redaksi',
                'severity' => $rule->severity ?? 'warning',
                'status' => $rule->status ?? 'published',
                'is_active' => (bool) ($rule->active ?? true),
                'snapshot' => json_encode($freshRule),
                'change_reason' => 'Refactoring PATIH: Penyederhanaan jenis pemeriksaan menjadi Visual',
                'created_by' => null,
                'created_at' => $now,
            ]);

            $migratedRulesCount++;
        }

        Log::info("Migrasi jenis pemeriksaan: {$migratedRulesCount} aturan berjenis text_visual/hybrid berhasil diperbarui menjadi visual.");

        // 2. Migrasi API Keys dari 'both' ke 'unassigned' (Perlu Penetapan Pool)
        $affectedKeys = DB::table('gemini_api_keys')
            ->where('usage_pool', 'both')
            ->update([
                'usage_pool' => 'unassigned',
                'updated_at' => $now,
            ]);

        Log::info("Migrasi API key: {$affectedKeys} kunci dipindahkan dari 'both' ke 'unassigned' (menunggu penetapan pool operasional oleh Admin).");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();

        // 1. Revert snapshot versi 2 yang dibuat oleh refactoring ini
        $migratedVersions = DB::table('inspection_rule_versions')
            ->where('change_reason', 'Refactoring PATIH: Penyederhanaan jenis pemeriksaan menjadi Visual')
            ->get();

        foreach ($migratedVersions as $v) {
            $prevVersion = max(1, $v->version - 1);

            DB::table('inspection_rules')
                ->where('id', $v->inspection_rule_id)
                ->update([
                    'inspection_type' => 'text_visual',
                    'evaluation_mode' => 'hybrid',
                    'version' => $prevVersion,
                    'updated_at' => $now,
                ]);

            DB::table('inspection_rule_versions')->where('id', $v->id)->delete();
        }

        // 2. Kembalikan pool 'unassigned' ke 'both'
        DB::table('gemini_api_keys')
            ->where('usage_pool', 'unassigned')
            ->update([
                'usage_pool' => 'both',
                'updated_at' => $now,
            ]);
    }
};
