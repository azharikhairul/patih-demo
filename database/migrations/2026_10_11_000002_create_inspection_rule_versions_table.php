<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates table inspection_rule_versions to store immutable historical snapshots
     * of rules whenever instructions or definitions are revised.
     */
    public function up(): void
    {
        Schema::create('inspection_rule_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_rule_id')
                ->constrained('inspection_rules')
                ->cascadeOnDelete();

            $table->unsignedInteger('version')->default(1);
            $table->string('rule_code', 50);
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('instruction')->nullable();
            $table->json('instruction_data')->nullable();

            $table->string('source', 50)->default('pedoman_bps');
            $table->string('source_reference', 255)->nullable();
            $table->string('inspection_type', 30)->default('text');
            $table->string('scope', 50)->default('document');
            $table->string('category', 100)->nullable();
            $table->string('severity', 30)->default('warning');
            $table->string('status', 30)->default('published');
            $table->boolean('is_active')->default(true);

            // Snapshot utuh seluruh atribut pada nomor versi ini
            $table->json('snapshot');

            // Alasan perubahan dan pengguna yang mengubah
            $table->text('change_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['inspection_rule_id', 'version']);
            $table->index('rule_code');
        });

        // Buat record histori awal (Versi 1) untuk seluruh aturan yang ada di database
        $rules = DB::table('inspection_rules')->get();
        $now = now();

        $versionRecords = [];
        foreach ($rules as $r) {
            $snapshotData = (array) $r;
            $versionRecords[] = [
                'inspection_rule_id' => $r->id,
                'version' => $r->version ?? 1,
                'rule_code' => $r->rule_code,
                'title' => $r->title,
                'description' => $r->description ?? $r->rule_detail,
                'instruction' => $r->instruction ?? $r->ketentuan_standard,
                'instruction_data' => $r->instruction_data,
                'source' => $r->source ?? 'pedoman_bps',
                'source_reference' => $r->source_reference ?? 'Pedoman Pembuatan Publikasi BPS 2023 Bab 4',
                'inspection_type' => $r->inspection_type ?? 'text',
                'scope' => $r->scope ?? 'document',
                'category' => $r->category,
                'severity' => $r->severity ?? 'warning',
                'status' => $r->status ?? 'published',
                'is_active' => (bool) $r->active,
                'snapshot' => json_encode($snapshotData),
                'change_reason' => 'Baseline konfigurasi aturan awal (Versi 1)',
                'created_by' => $r->created_by ?? null,
                'created_at' => $r->created_at ?? $now,
            ];

            if (count($versionRecords) >= 50) {
                DB::table('inspection_rule_versions')->insert($versionRecords);
                $versionRecords = [];
            }
        }

        if (!empty($versionRecords)) {
            DB::table('inspection_rule_versions')->insert($versionRecords);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_rule_versions');
    }
};
