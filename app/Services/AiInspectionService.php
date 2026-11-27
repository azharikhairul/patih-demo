<?php

namespace App\Services;

use App\Models\DocumentVersion;
use App\Models\InspectionResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Layanan Pemeriksaan Naskah Publikasi BPS (PubCheck 3.0).
 * 100% Menggunakan Mesin Audit Deterministik PyMuPDF secara mandiri tanpa ketergantungan API Key luar.
 */
class AiInspectionService
{
    protected DocumentPreprocessingService $preprocessingService;
    protected DeterministicPublicationInspectionService $deterministicService;

    /**
     * Hook opsional untuk melaporkan progres eksekusi background (RunPublicationInspectionJob).
     */
    protected ?\Closure $progressReporter = null;

    public function setProgressReporter(?callable $reporter): void
    {
        $this->progressReporter = $reporter !== null ? \Closure::fromCallable($reporter) : null;
    }

    /**
     * Callback pengecekan pembatalan eksplisit.
     */
    protected ?\Closure $cancellationChecker = null;

    public function setCancellationChecker(?callable $checker): void
    {
        $this->cancellationChecker = $checker !== null ? \Closure::fromCallable($checker) : null;
    }

    public function checkCancellation(): void
    {
        if ($this->cancellationChecker !== null) {
            ($this->cancellationChecker)();
        }
    }

    protected function reportProgress(string $stage, int $progress, ?int $pagesProcessed = null, ?int $totalPages = null): void
    {
        if ($this->progressReporter !== null) {
            ($this->progressReporter)($stage, $progress, $pagesProcessed, $totalPages);
        }
    }

    public function __construct(
        ?DocumentPreprocessingService $preprocessingService = null,
        ?DeterministicPublicationInspectionService $deterministicService = null
    ) {
        $this->preprocessingService = $preprocessingService ?? app(DocumentPreprocessingService::class);
        $this->deterministicService = $deterministicService ?? app(DeterministicPublicationInspectionService::class);
    }

    public function getDeterministicService(): DeterministicPublicationInspectionService
    {
        return $this->deterministicService;
    }

    /**
     * Jalankan proses pemeriksaan dokumen menggunakan mesin deterministik PubCheck 3.0.
     */
    public function inspect(DocumentVersion $version): array
    {
        // 1. Validasi status Preprocessing & Muat artefak preprocessing
        $this->reportProgress('Menyiapkan evaluasi aturan', 5);
        $this->checkCancellation();

        $artifacts = $this->preprocessingService->loadPreprocessedArtifacts($version);
        $path = $artifacts['pdf_path'];
        $pageCount = (int) $artifacts['page_count'];

        // 2. Muat katalog aturan resmi dari berkas acuan baku
        $catalogPath = storage_path('app/rules/pubcheck_rules_catalog.json');
        $catalogRules = [];
        if (file_exists($catalogPath)) {
            $catData = json_decode(file_get_contents($catalogPath), true);
            $catalogRules = $catData['rules'] ?? [];
        }

        $totalRules = count($catalogRules);
        $this->reportProgress("Tahap 1: Memuat kerangka acuan {$totalRules} aturan PubCheck BPS 2023", 10);
        $this->checkCancellation();

        // 3. Jalankan evaluasi deterministik resmi menggunakan audit_engine.py
        $this->reportProgress("Tahap Awal: Memetakan profil struktur dinamis naskah publikasi", 45, (int) round($pageCount * 0.4), $pageCount);
        $this->checkCancellation();

        $deterministicAudit = $this->deterministicService->inspect($path, $version->document?->judul);

        // Simpan cache hasil audit JSON untuk kebutuhan visual viewer / workspace
        if (is_array($deterministicAudit) && !empty($deterministicAudit['findings'])) {
            $jsonDir = storage_path('app/inspections');
            if (!is_dir($jsonDir)) {
                @mkdir($jsonDir, 0755, true);
            }
            @file_put_contents($jsonDir . "/pubcheck_{$version->id}.json", json_encode($deterministicAudit, JSON_UNESCAPED_UNICODE));
        }

        $dynStageCount = count($deterministicAudit['stages'] ?? []);
        $stageMsg = $dynStageCount > 0
            ? "Menyelesaikan {$dynStageCount} tahapan dinamis & validasi silang antardata"
            : "Memeriksa batang tubuh bab, daftar pustaka, & validasi silang data";
        $this->reportProgress($stageMsg, 85, (int) round($pageCount * 0.85), $pageCount);
        $this->checkCancellation();

        $detEvaluations = $deterministicAudit['rule_evaluations'] ?? [];

        // 4. Susun daftar temuan terstruktur yang kompatibel dengan tabel inspection_results
        $findingsToSave = [];

        foreach ($catalogRules as $ruleMeta) {
            $code = $ruleMeta['code'];
            $ruleTitle = $ruleMeta['title'] ?? $code;
            $ruleCat = $ruleMeta['dimension'] ?? 'Umum';
            $ruleDesc = $ruleMeta['description'] ?? "Kaidah {$code} sesuai Pedoman BPS 2023.";
            $ruleRec = $ruleMeta['recommendation'] ?? "Sesuaikan dengan Pedoman Pembuatan Publikasi BPS 2023.";

            $eval = $detEvaluations[$code] ?? null;

            if ($eval) {
                $childFindings = !empty($eval['findings']) ? $eval['findings'] : [];

                if (!empty($childFindings)) {
                    foreach ($childFindings as $cf) {
                        $findingsToSave[] = [
                            'rule_code' => $code,
                            'title' => !empty($cf['rule_title']) ? $cf['rule_title'] : $ruleTitle,
                            'category' => !empty($cf['rule_category']) ? $cf['rule_category'] : $ruleCat,
                            'status' => $cf['status'] ?? $eval['status'] ?? 'Tidak Sesuai',
                            'rule_detail' => !empty($cf['standard']) ? $cf['standard'] : $ruleDesc,
                            'halaman' => $cf['page_number'] ?? $eval['page_number'],
                            'page_type' => null,
                            'ketentuan_standard' => !empty($cf['standard']) ? $cf['standard'] : $ruleDesc,
                            'temuan_sistem' => $cf['finding'] ?? $eval['finding'],
                            'catatan_ai' => $cf['recommendation'] ?? $eval['recommendation'] ?? $ruleRec,
                            'confidence' => $cf['confidence'] ?? $eval['confidence'] ?? 0.95,
                            'ai_provider' => $cf['evaluation_source'] ?? $eval['evaluation_source'] ?? 'Deterministic Audit Engine (PubCheck 3.0)',
                            'evidence_type' => 'deterministik',
                            'evidence_data' => $cf,
                        ];
                    }
                } else {
                    $findingsToSave[] = [
                        'rule_code' => $code,
                        'title' => !empty($eval['rule_title']) ? $eval['rule_title'] : $ruleTitle,
                        'category' => !empty($eval['rule_category']) ? $eval['rule_category'] : $ruleCat,
                        'status' => $eval['status'] ?? 'Sesuai',
                        'rule_detail' => !empty($eval['standard']) ? $eval['standard'] : $ruleDesc,
                        'halaman' => $eval['page_number'] ?? null,
                        'page_type' => null,
                        'ketentuan_standard' => !empty($eval['standard']) ? $eval['standard'] : $ruleDesc,
                        'temuan_sistem' => $eval['finding'] ?? 'Format telah sesuai pedoman BPS 2023.',
                        'catatan_ai' => $eval['recommendation'] ?? $ruleRec,
                        'confidence' => $eval['confidence'] ?? 0.95,
                        'ai_provider' => $eval['evaluation_source'] ?? 'Deterministic Audit Engine (PubCheck 3.0)',
                        'evidence_type' => 'deterministik',
                        'evidence_data' => $eval['evidence'] ?? null,
                    ];
                }
            } else {
                // Rule yang belum dievaluasi otomatis ditandai Verifikasi
                $findingsToSave[] = [
                    'rule_code' => $code,
                    'title' => $ruleTitle,
                    'category' => $ruleCat,
                    'status' => 'Verifikasi',
                    'rule_detail' => $ruleDesc,
                    'halaman' => null,
                    'page_type' => null,
                    'ketentuan_standard' => $ruleDesc,
                    'temuan_sistem' => "Aturan resmi [{$code}] memerlukan verifikasi oleh petugas pemeriksa.",
                    'catatan_ai' => $ruleRec,
                    'confidence' => 0.5,
                    'ai_provider' => 'Deterministic Audit Engine (PubCheck 3.0)',
                    'evidence_type' => 'deterministik',
                    'evidence_data' => null,
                ];
            }
        }

        $this->checkCancellation();
        $this->reportProgress('Menyusun dan menyimpan hasil temuan pemeriksaan', 97);

        // 5. Simpan seluruh temuan ke database
        return $this->saveFindings($version, [
            'findings' => $findingsToSave,
            'total_rules' => $totalRules,
        ]);
    }

    protected function saveFindings(DocumentVersion $version, array $aiData): array
    {
        $this->checkCancellation();

        $findings = isset($aiData['findings']) ? $aiData['findings'] : $aiData;
        $createdResults = [];

        $this->reportProgress('Menyimpan hasil pemeriksaan', 99);
        $this->checkCancellation();

        DB::transaction(function () use ($version, $findings, &$createdResults) {
            // Hapus hasil lama secara atomik saat hasil baru siap disimpan
            $version->inspectionResults()->delete();

            foreach ($findings as $item) {
                $rawStatus = $item['status'] ?? '';
                $status = in_array($rawStatus, ['Sesuai', 'Tidak Sesuai', 'Verifikasi', 'Belum Dievaluasi', 'Tidak Berlaku'])
                    ? $rawStatus
                    : 'Belum Dievaluasi';

                $createdResults[] = InspectionResult::create([
                    'document_version_id' => $version->id,
                    'rule_code' => \Illuminate\Support\Str::limit($item['rule_code'] ?? 'PUB.0', 50, ''),
                    'title' => \Illuminate\Support\Str::limit($item['title'] ?? 'Kesesuaian Pedoman', 255, ''),
                    'category' => \Illuminate\Support\Str::limit($item['category'] ?? 'Umum', 255, ''),
                    'status' => $status,
                    'rule_detail' => !empty($item['rule_detail']) ? \Illuminate\Support\Str::limit($item['rule_detail'], 250, '...') : null,
                    'halaman' => $item['halaman'] ?? null,
                    'page_type' => !empty($item['page_type']) ? \Illuminate\Support\Str::limit($item['page_type'], 50, '') : null,
                    'ketentuan_standard' => $item['ketentuan_standard'] ?? null,
                    'temuan_sistem' => $item['temuan_sistem'] ?? null,
                    'catatan_ai' => $item['catatan_ai'] ?? null,
                    'confidence' => $item['confidence'] ?? null,
                    'ai_provider' => !empty($item['ai_provider']) ? \Illuminate\Support\Str::limit($item['ai_provider'], 100, '') : 'Deterministic Audit Engine (PubCheck 3.0)',
                    'evidence_type' => !empty($item['evidence_type']) ? \Illuminate\Support\Str::limit($item['evidence_type'], 50, '') : 'deterministik',
                    'evidence_data' => $item['evidence_data'] ?? null,
                    'is_verified' => false,
                ]);
            }
        });

        $totalFindings = count($createdResults);

        return [
            'success' => true,
            'status' => 'completed',
            'findings_count' => $totalFindings,
            'message' => "Pemeriksaan selesai dengan {$totalFindings} catatan aturan.",
        ];
    }
}
