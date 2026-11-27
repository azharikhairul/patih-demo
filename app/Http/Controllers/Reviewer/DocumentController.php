<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Jobs\RunPublicationInspectionJob;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\InspectionRun;
use App\Models\User;
use App\Services\Ai\GeminiKeyManager;
use App\Services\AiInspectionService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DocumentController extends Controller
{
    /**
     * Tampilkan halaman Dashboard untuk Petugas Pemeriksa.
     */
    public function dashboard(): Response
    {
        $totalDokumen = Document::count();
        $menunggu = Document::where('status', 'menunggu_pemeriksaan')->count();
        $diproses = Document::where('status', 'sedang_diperiksa')->count();
        $revisi = Document::where('status', 'perlu_perbaikan')->count();
        $selesai = Document::where('status', 'selesai')->count();

        $dokumenTerbaru = Document::with(['versions', 'uploader'])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get()
            ->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'nomor_dokumen' => $doc->doc_code,
                    'judul' => $doc->judul,
                    'pengaju' => $doc->uploader->name ?? 'Pengaju',
                    'unit_kerja' => 'BPS',
                    'jumlah_halaman' => $doc->jumlah_halaman ?? 0,
                    'status' => $doc->status_label,
                    'tanggal_diterima' => $doc->created_at->format('d M Y, H:i'),
                ];
            });

        return Inertia::render('reviewer/Dashboard', [
            'stats' => [
                'total_dokumen' => $totalDokumen,
                'menunggu' => $menunggu,
                'diproses' => $diproses,
                'revisi' => $revisi,
                'selesai' => $selesai,
            ],
            'dokumenTerbaru' => $dokumenTerbaru,
        ]);
    }

    /**
     * Tampilkan daftar dokumen masuk (Dokumen yang perlu diperiksa atau sedang diperiksa).
     */
    public function index(Request $request): Response
    {
        // Ambil semua dokumen dengan relasi versi, reviewer, dan user (pengaju)
        // Diurutkan berdasarkan updated_at terbaru (dokumen yang baru masuk/diperbarui)
        $documents = Document::with(['versions.reviewer', 'versions.inspectionRuns.user', 'uploader'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $formattedDocuments = $documents->map(function ($doc) {
            // Ambil versi terbaru
            $latestVersion = $doc->versions->sortByDesc('versi')->first();
            
            // Format riwayat versi
            $riwayatVersi = $doc->versions->sortByDesc('versi')->map(function ($version) use ($latestVersion) {
                return [
                    'id' => $version->id,
                    'versi' => 'v' . $version->versi,
                    'nama_file' => $version->nama_file,
                    'halaman' => $version->jumlah_halaman ? $version->jumlah_halaman . ' hal' : '-',
                    'ukuran' => number_format($version->file_size / 1024, 1) . ' KB',
                    'waktu_upload' => $version->created_at->format('d M Y H:i'),
                    'pemeriksa' => $version->reviewer_name ?? $version->reviewer?->name ?? 'Belum diperiksa',
                    'pemeriksa_email' => $version->reviewer?->email,
                    'is_aktif' => $version->id === $latestVersion?->id,
                    'preprocessing_status' => $version->preprocessing_status,
                    'preprocessing_progress' => $version->preprocessing_progress,
                    'can_inspect' => $version->canInspect(),
                ];
            })->values()->toArray();

            return [
                'id' => $doc->id,
                'docCode' => $doc->doc_code,
                'judul' => $doc->judul,
                'kategori' => 'Publikasi BPS',
                'pengaju' => $doc->uploader->name,
                'pengaju_email' => $doc->uploader->email,
                'instansi' => 'BPS',
                'versi' => 'v' . $doc->versi,
                'halaman' => $doc->jumlah_halaman ?? 0,
                'ukuranFile' => number_format($doc->file_size / (1024 * 1024), 2) . ' MB',
                'status' => $doc->status_label,
                'tanggal_masuk' => $doc->created_at->format('d M Y H:i'),
                'pemeriksa' => $latestVersion?->reviewer_name ?? $latestVersion?->reviewer?->name ?? 'Belum diperiksa',
                'pemeriksa_email' => $latestVersion?->reviewer?->email,
                'keterangan' => $doc->keterangan ?? '-',
                'sesuai' => 0, // Mock, nanti dihitung dari rule engine
                'tidak_sesuai' => 0, // Mock
                'verifikasi' => 0, // Mock
                'metadata' => [
                    'jumlah_halaman' => ($doc->jumlah_halaman ?? 0) . ' halaman',
                    'ukuran_file' => number_format($doc->file_size / (1024 * 1024), 2) . ' MB',
                    'judul_metadata' => $doc->judul,
                    'penulis' => $doc->uploader->name,
                    'format' => strtoupper(explode('/', $doc->mime_type)[1] ?? 'PDF'),
                ],
                'riwayat_versi' => $riwayatVersi,
            ];
        });

        return Inertia::render('reviewer/DokumenMasuk', [
            'documents' => $formattedDocuments,
        ]);
    }

    /**
     * Menampilkan detail dokumen untuk reviewer.
     */
    public function show(Document $document): Response
    {
        $document->load(['versions.inspectionResults', 'versions.reviewer', 'versions.inspectionRuns.user', 'uploader']);

        $activeRuns = InspectionRun::where('document_id', $document->id)
            ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
            ->where('cancel_requested', false)
            ->get()
            ->keyBy('document_version_id');

        $riwayatVersi = $document->versions->sortByDesc('versi')->map(function ($version) use ($document, $activeRuns) {
            $stats = $this->calculateRuleStats($version->inspectionResults, $version);
            $activeRun = $activeRuns->get($version->id);

            return [
                'id' => $version->id,
                'versi' => 'v' . $version->versi,
                'versiNumber' => $version->versi,
                'nama_file' => $version->nama_file,
                'tipe' => strtoupper(explode('/', $version->mime_type)[1] ?? 'PDF'),
                'halaman' => $version->jumlah_halaman ? $version->jumlah_halaman . ' Halaman' : '-',
                'ukuran' => number_format($version->file_size / (1024 * 1024), 2) . ' MB',
                'waktu_upload' => $version->created_at->format('d M Y H:i'),
                'status' => $version->status_label,
                'status_label' => $version->status_label,
                'pemeriksa' => $version->reviewer_name ?? $version->reviewer?->name ?? 'Belum diperiksa',
                'pemeriksa_email' => $version->reviewer?->email,
                'keterangan' => $version->keterangan ?? '-',
                'ringkasan_ai' => $version->catatan_reviewer ?? '',
                'pengunggah' => $document->uploader->name,
                'is_aktif' => $version->versi === $document->versi,
                'workspace_url' => route('reviewer.workspace', [$document->id, $version->versi]),
                'download_url' => route('reviewer.dokumen.versi.download', [$document->id, $version->versi]),
                'stats' => $stats,
                'active_inspection' => $activeRun?->toStatusPayload(),
                'preprocessing_status' => $version->preprocessing_status,
                'preprocessing_progress' => $version->preprocessing_progress,
                'preprocessing_stage' => $version->preprocessing_stage,
                'preprocessing_error' => $version->preprocessing_error,
                'preprocessing_started_at' => $version->preprocessing_started_at?->format('d M Y H:i'),
                'preprocessing_completed_at' => $version->preprocessing_completed_at?->format('d M Y H:i'),
                'can_inspect' => $version->canInspect(),
            ];
        })->values()->toArray();

        $latestVersion = $document->versions->sortByDesc('versi')->first();

        $detailData = [
            'id' => $document->id,
            'docCode' => $document->doc_code,
            'judul' => $document->judul,
            'pengaju_nama' => $document->uploader->name,
            'pengaju_email' => $document->uploader->email,
            'tanggal_pengajuan' => $document->created_at->format('d M Y H:i'),
            'riwayat_versi' => $riwayatVersi,
            'preprocessing_status' => $latestVersion?->preprocessing_status,
            'preprocessing_progress' => $latestVersion?->preprocessing_progress,
            'preprocessing_stage' => $latestVersion?->preprocessing_stage,
            'preprocessing_error' => $latestVersion?->preprocessing_error,
            'preprocessing_started_at' => $latestVersion?->preprocessing_started_at?->format('d M Y H:i'),
            'preprocessing_completed_at' => $latestVersion?->preprocessing_completed_at?->format('d M Y H:i'),
            'can_inspect' => $latestVersion?->canInspect() ?? false,
        ];

        $aiConfig = [
            'provider' => 'PubCheck 3.0',
            'model' => 'Deterministic PyMuPDF Engine',
            'text_model' => 'PubCheck Engine 2026',
            'vision_model' => 'PyMuPDF Layout Extractor',
        ];

        return Inertia::render('reviewer/DokumenDetail', [
            'document' => $detailData,
            'aiConfig' => $aiConfig,
            'preprocessing_status' => $latestVersion?->preprocessing_status,
            'preprocessing_progress' => $latestVersion?->preprocessing_progress,
            'preprocessing_stage' => $latestVersion?->preprocessing_stage,
            'preprocessing_error' => $latestVersion?->preprocessing_error,
            'preprocessing_started_at' => $latestVersion?->preprocessing_started_at?->format('d M Y H:i'),
            'preprocessing_completed_at' => $latestVersion?->preprocessing_completed_at?->format('d M Y H:i'),
            'can_inspect' => $latestVersion?->canInspect() ?? false,
        ]);
    }

    /**
     * Unduh file versi dokumen (Reviewer access).
     */
    public function downloadVersion(Request $request, Document $document, int $version)
    {
        // Cari versi dokumen berdasarkan nomor versi
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        $path = $versionModel->path_file;

        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->download($path, $versionModel->nama_file);
    }

    /**
     * Preview stream inline file PDF (Reviewer access).
     */
    public function previewVersion(Request $request, Document $document, int $version)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();
        $path = $versionModel->path_file;

        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
        $fileSize = filesize($fullPath);

        // Gunakan BinaryFileResponse yang mendukung HTTP Range Request.
        // Ini KRITIS untuk optimasi memori: PDF.js dengan disableAutoFetch=true
        // akan hanya mengunduh bagian file yang diperlukan (per halaman),
        // bukan seluruh file 30-60MB sekaligus ke RAM browser.
        $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($fullPath);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'inline; filename="' . $versionModel->nama_file . '"');
        $response->headers->set('Accept-Ranges', 'bytes');
        $response->headers->set('Cache-Control', 'public, max-age=86400'); // Cache 24 jam agar tidak re-download
        $response->headers->set('Access-Control-Allow-Headers', 'Range');
        $response->headers->set('Access-Control-Expose-Headers', 'Accept-Ranges, Content-Range, Content-Length');

        // Proses Range Request dari PDF.js
        $response->prepare(request());

        return $response;
    }

    /**
     * Jalankan proses penyiapan / ekstraksi dokumen secara langsung (synchronous).
     */
    public function preprocessNow(Request $request, Document $document, int $version, \App\Services\DocumentPreprocessingService $preprocessingService)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        try {
            @set_time_limit(300);

            $versionModel->update([
                'preprocessing_status' => DocumentVersion::PREPROCESS_PROCESSING,
                'preprocessing_progress' => 10,
                'preprocessing_stage' => 'Memulai ekstraksi langsung',
                'preprocessing_error' => null,
            ]);

            $preprocessingService->preprocess($versionModel);

            return back()->with('success', 'Persiapan dokumen berhasil diselesaikan. Dokumen kini siap diperiksa.');
        } catch (\Throwable $e) {
            Log::error("Manual preprocess failed for Version #{$versionModel->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            $versionModel->update([
                'preprocessing_status' => DocumentVersion::PREPROCESS_FAILED,
                'preprocessing_error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal memproses dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Buka workspace pemeriksaan.
     */
    public function workspace(Request $request, Document $document, int $version, AiInspectionService $aiService): Response
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        // Jika statusnya masih Menunggu Pemeriksaan, ubah jadi Sedang Diperiksa saat reviewer membuka workspace
        if ($versionModel->status === Document::STATUS_MENUNGGU) {
            $versionModel->update(['status' => Document::STATUS_DIPERIKSA]);
            if ($document->versi == $version) {
                $document->update(['status' => Document::STATUS_DIPERIKSA]);
            }
        }

        // Ambil hasil pemeriksaan yang sudah di-generate (atau kosong sebelum AI dijalankan)
        $findings = $versionModel->inspectionResults()->get();
        
        // Format grouping by Category (urut berdasarkan Tahapan 1 s.d. 9) & UNIQUE RULE
        $groupedFindings = $findings->groupBy('category')->sortBy(function ($items, $key) {
            preg_match('/Tahapan\s+(\d+)/i', (string) $key, $m);
            return isset($m[1]) ? (int) $m[1] : 99;
        })->map(function ($catItems, $categoryName) {
            $uniqueRules = $catItems->groupBy('rule_code')->map(function ($ruleRows, $ruleCode) use ($categoryName) {
                $statuses = $ruleRows->pluck('status')->unique();
                if ($statuses->contains('Tidak Sesuai')) {
                    $ruleStatus = 'Tidak Sesuai';
                } elseif ($statuses->contains('Verifikasi')) {
                    $ruleStatus = 'Verifikasi';
                } elseif ($statuses->contains('Sesuai')) {
                    $ruleStatus = 'Sesuai';
                } elseif ($statuses->contains('Tidak Berlaku')) {
                    $ruleStatus = 'Tidak Berlaku';
                } else {
                    $ruleStatus = 'Belum Dievaluasi';
                }

                // Ambil finding yang bermasalah terlebih dahulu (Tidak Sesuai / Verifikasi)
                $problemRows = $ruleRows->filter(fn($r) => in_array($r->status, ['Tidak Sesuai', 'Verifikasi']));
                $displayRows = $problemRows->isNotEmpty() ? $problemRows : $ruleRows;
                $primaryRow = $displayRows->first();

                // Build child findings: handles multiple DB rows AND nested findings array in evidence_data (Generic Pattern)
                $childFindings = [];

                foreach ($ruleRows as $rIdx => $row) {
                    $evData = $row->evidence_data ?? [];
                    $isDocWide = (($evData['scope'] ?? '') === 'document_wide');

                    // 1. Nested explicit findings array (Generic data model: evidence_data['findings'])
                    if (!empty($evData['findings']) && is_array($evData['findings'])) {
                        foreach ($evData['findings'] as $fIdx => $f) {
                            $fPage = $f['physical_page'] ?? $f['halaman'] ?? null;
                            if ($fPage === null && empty($f['bbox']) && empty($f['matched_text'])) {
                                continue;
                            }
                            $fChapter = $f['chapter'] ?? $f['bab'] ?? null;
                            $fTitle = $f['title'] ?? ($fChapter ? 'Bab ' . $fChapter : null);
                            $fPrinted = $f['printed_page'] ?? null;
                            $fStatus = $f['status'] ?? $row->status;
                            $fTemuan = $f['temuan_sistem'] ?? $f['temuanSistem'] ?? ($fChapter ? "Bab {$fChapter} — {$fTitle} dimulai pada halaman fisik genap (verso Hal {$fPage}" . ($fPrinted ? ", tercetak Hal {$fPrinted}" : "") . ")." : $row->temuan_sistem);
                            $fCatatan = $f['catatan_ai'] ?? $f['catatanAI'] ?? ($fChapter ? "Sisipkan 1 halaman kosong (blank page) sebelum Bab {$fChapter} (sebelum Hal {$fPage}) agar bergeser ke halaman ganjil (rekto)." : $row->catatan_ai);

                            $childFindings[] = [
                                'id' => $f['id'] ?? ($row->id . '-' . ($fIdx + 1)),
                                'ruleCode' => $row->rule_code,
                                'halaman' => $fPage !== null ? (int) $fPage : null,
                                'status' => $fStatus,
                                'temuanSistem' => $fTemuan,
                                'catatanAI' => $fCatatan,
                                'evidenceType' => $f['evidence_type'] ?? $row->evidence_type,
                                'evidenceData' => $f['evidence_data'] ?? $f,
                                'isVerified' => (bool) ($f['is_verified'] ?? $row->is_verified),
                                'catatanPetugas' => $f['catatan_petugas'] ?? $row->catatan_petugas,
                            ];
                        }
                    }
                    // 2. Nested violating_even_chapters array (khusus 4.1.5.b jika belum di-wrap ke findings)
                    elseif (!empty($evData['violating_even_chapters']) && is_array($evData['violating_even_chapters'])) {
                        foreach ($evData['violating_even_chapters'] as $cIdx => $c) {
                            $childFindings[] = [
                                'id' => $row->id . '-bab-' . $c['bab'],
                                'ruleCode' => $row->rule_code,
                                'halaman' => (int) $c['physical_page'],
                                'status' => 'Tidak Sesuai',
                                'temuanSistem' => "Bab {$c['bab']} — {$c['title']} dimulai pada halaman fisik genap (verso Hal {$c['physical_page']}, tercetak Hal {$c['printed_page']}). Sesuai Pedoman BPS klausul 4.1.5.b, setiap awal bab baru wajib diletakkan pada halaman ganjil (rekto).",
                                'catatanAI' => "Sisipkan 1 halaman kosong (blank page) sebelum Bab {$c['bab']} (sebelum Hal {$c['physical_page']}) agar bergeser ke halaman ganjil (rekto).",
                                'evidenceType' => 'whole_page',
                                'evidenceData' => [
                                    'chapter' => $c['bab'],
                                    'bab' => $c['bab'],
                                    'title' => $c['title'] ?? ('Bab ' . $c['bab']),
                                    'physical_page' => (int) $c['physical_page'],
                                    'printed_page' => $c['printed_page'],
                                    'is_rekto' => false,
                                ],
                                'isVerified' => (bool) $row->is_verified,
                                'catatanPetugas' => $row->catatan_petugas,
                            ];
                        }
                    }
                    // 3. Row standar tunggal: HANYA dibuat jika memiliki lokasi fisik nyata dan BUKAN document_wide tanpa lokasi
                    elseif ($row->halaman !== null && !$isDocWide && (!isset($evData['findings']) || !empty($evData['findings']))) {
                        $childFindings[] = [
                            'id' => $row->id ?? ($rIdx + 1),
                            'ruleCode' => $row->rule_code,
                            'halaman' => $row->halaman,
                            'status' => $row->status,
                            'temuanSistem' => $row->temuan_sistem,
                            'catatanAI' => $row->catatan_ai,
                            'evidenceType' => $row->evidence_type,
                            'evidenceData' => $row->evidence_data,
                            'isVerified' => (bool) $row->is_verified,
                            'catatanPetugas' => $row->catatan_petugas,
                        ];
                    }
                }

                $problemFindings = array_values(array_filter($childFindings, fn($f) => in_array($f['status'], ['Tidak Sesuai', 'Verifikasi'])));
                $findingsCount = count($problemFindings);
                if ($findingsCount === 0 && in_array($ruleStatus, ['Tidak Sesuai', 'Verifikasi']) && !empty($childFindings)) {
                    $findingsCount = count($childFindings);
                }

                $primaryFinding = !empty($problemFindings) ? $problemFindings[0] : (!empty($childFindings) ? $childFindings[0] : null);
                $primaryHalaman = $primaryFinding ? $primaryFinding['halaman'] : $primaryRow->halaman;

                return [
                    'id' => 'R-' . $ruleCode,
                    'ruleCode' => $ruleCode,
                    'title' => $primaryRow->title,
                    'category' => $categoryName,
                    'status' => $ruleStatus,
                    'ruleDetail' => $primaryRow->rule_detail,
                    'halaman' => $primaryHalaman,
                    'ketentuanStandard' => $primaryRow->ketentuan_standard,
                    'temuanSistem' => $primaryRow->temuan_sistem,
                    'catatanAI' => $primaryRow->catatan_ai,
                    'evidenceType' => $primaryRow->evidence_type,
                    'evidenceData' => $primaryRow->evidence_data,
                    'isVerified' => (bool) $primaryRow->is_verified,
                    'catatanPetugas' => $primaryRow->catatan_petugas,
                    'findingsCount' => $findingsCount,
                    'findings' => $childFindings,
                ];
            })->values()->toArray();

            $isAdditionalAi = ($categoryName === 'Pemeriksaan Tambahan (AI)');
            return [
                'id' => Str::slug($categoryName) ?: 'cat-' . md5($categoryName),
                'name' => $categoryName,
                'isOpen' => true,
                'is_additional_ai' => $isAdditionalAi,
                'parent_rule_results' => count($uniqueRules),
                'child_findings' => collect($uniqueRules)->sum('findingsCount'),
                'database_records' => $catItems->count(),
                'totalFindings' => count($uniqueRules),
                'items' => $uniqueRules,
            ];
        })->values()->toArray();

        // Ambil semua versi dokumen untuk perbandingan revisi (v1 vs v2, dst)
        $allVersions = $document->versions()->orderBy('versi')->with('inspectionResults')->get();
        $availableVersions = $allVersions->map(function ($ver) use ($document) {
            $stats = $this->calculateRuleStats($ver->inspectionResults, $ver);
            $pubcheckMap = $this->loadPubcheckFindingsByRule($ver);

            return [
                'id' => $ver->id,
                'versi' => $ver->versi,
                'versiLabel' => 'v' . $ver->versi,
                'nama_file' => $ver->nama_file,
                'status' => $ver->status_label,
                'status_raw' => $ver->status,
                'jumlah_halaman' => $ver->jumlah_halaman,
                'created_at' => $ver->created_at->format('d M Y H:i'),
                'keterangan' => $ver->keterangan ?? '-',
                'preprocessing_status' => $ver->preprocessing_status,
                'preprocessing_progress' => $ver->preprocessing_progress,
                'preprocessing_stage' => $ver->preprocessing_stage,
                'preprocessing_error' => $ver->preprocessing_error,
                'preprocessing_started_at' => $ver->preprocessing_started_at?->format('d M Y H:i'),
                'preprocessing_completed_at' => $ver->preprocessing_completed_at?->format('d M Y H:i'),
                'can_inspect' => $ver->canInspect(),
                'preview_url' => route('reviewer.dokumen.versi.preview', [$document->id, $ver->versi]),
                'download_url' => route('reviewer.dokumen.versi.download', [$document->id, $ver->versi]),
                'workspace_url' => route('reviewer.workspace', [$document->id, $ver->versi]),
                'stats' => $stats,
                'findings' => $ver->inspectionResults->map(function ($item) use ($pubcheckMap) {
                    $sev = $this->resolveFindingSeverity($item, $pubcheckMap);
                    $statusLabel = $this->resolveFindingStatusLabel($sev);

                    return [
                        'id' => 'R-' . $item->rule_code . ($item->id ? '-' . $item->id : ($item->halaman ? '-p' . $item->halaman : '')),
                        'ruleCode' => $item->rule_code,
                        'title' => $item->title,
                        'category' => $item->category,
                        'status' => $statusLabel,
                        'severity' => $sev,
                        'ruleDetail' => $item->rule_detail,
                        'halaman' => $item->halaman,
                        'ketentuanStandard' => $item->ketentuan_standard,
                        'temuanSistem' => $item->temuan_sistem,
                        'catatanAI' => $item->catatan_ai,
                        'evidenceType' => $item->evidence_type,
                        'evidenceData' => $item->evidence_data,
                        'isVerified' => (boolean) $item->is_verified,
                        'catatanPetugas' => $item->catatan_petugas,
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();

        $aiUnavailableCount = $findings->filter(function ($item) {
            return ($item->ai_provider === 'gemini_unavailable')
                || (is_array($item->evidence_data) && ($item->evidence_data['ai_unavailable'] ?? false))
                || str_contains($item->catatan_ai ?? '', 'AI Text Gemini tidak tersedia');
        })->pluck('rule_code')->unique()->count();

        $latestRun = InspectionRun::where('document_version_id', $versionModel->id)
            ->latest('id')
            ->first();

        $activeRun = InspectionRun::where('document_version_id', $versionModel->id)
            ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
            ->where('cancel_requested', false)
            ->latest('id')
            ->first();

        if ($activeRun) {
            $inspectionStatus = 'PROCESSING';
        } elseif ($latestRun && $latestRun->status === InspectionRun::STATUS_FAILED) {
            $inspectionStatus = 'FAILED';
        } elseif ($latestRun && ($latestRun->status === InspectionRun::STATUS_CANCELLED || $latestRun->cancel_requested)) {
            $inspectionStatus = 'CANCELLED';
        } elseif ($latestRun && $latestRun->status === InspectionRun::STATUS_COMPLETED) {
            if ($findings->isNotEmpty()) {
                $inspectionStatus = ($aiUnavailableCount > 0) ? 'PARTIAL' : 'COMPLETE';
            } else {
                $inspectionStatus = 'INCOMPLETE';
            }
        } elseif ($findings->isNotEmpty()) {
            $inspectionStatus = ($aiUnavailableCount > 0) ? 'PARTIAL' : 'COMPLETE';
        } else {
            $inspectionStatus = 'NOT_STARTED';
        }

        // Sertakan payload run aktif, atau jika tidak ada run aktif tapi run terakhir gagal/dibatalkan,
        // sertakan payload run terakhir agar workspace mengetahui konteks kegagalan/pembatalan tersebut.
        $inspectionPayload = $activeRun?->toStatusPayload()
            ?? (($latestRun && in_array($latestRun->status, [InspectionRun::STATUS_FAILED, InspectionRun::STATUS_CANCELLED]))
                ? $latestRun->toStatusPayload()
                : null);

        return Inertia::render('reviewer/Workspace', [
            'document' => [
                'id' => $document->id,
                'docCode' => $document->doc_code ?? $document->kode,
                'judul' => $document->judul,
                'versi' => 'v' . $versionModel->versi,
                'path_file' => $versionModel->path_file,
                'status' => $versionModel->status_label,
                'preview_url' => route('reviewer.dokumen.versi.preview', [$document->id, $versionModel->versi]),
                'download_url' => route('reviewer.dokumen.versi.download', [$document->id, $versionModel->versi]),
                'jumlah_halaman' => $versionModel->jumlah_halaman ?? 150,
                'preprocessing_status' => $versionModel->preprocessing_status,
                'preprocessing_progress' => $versionModel->preprocessing_progress,
                'preprocessing_stage' => $versionModel->preprocessing_stage,
                'preprocessing_error' => $versionModel->preprocessing_error,
                'preprocessing_started_at' => $versionModel->preprocessing_started_at?->format('d M Y H:i'),
                'preprocessing_completed_at' => $versionModel->preprocessing_completed_at?->format('d M Y H:i'),
                'can_inspect' => $versionModel->canInspect(),
            ],
            'preprocessing_status' => $versionModel->preprocessing_status,
            'preprocessing_progress' => $versionModel->preprocessing_progress,
            'preprocessing_stage' => $versionModel->preprocessing_stage,
            'preprocessing_error' => $versionModel->preprocessing_error,
            'preprocessing_started_at' => $versionModel->preprocessing_started_at?->format('d M Y H:i'),
            'preprocessing_completed_at' => $versionModel->preprocessing_completed_at?->format('d M Y H:i'),
            'can_inspect' => $versionModel->canInspect(),
            'categories' => $groupedFindings,
            'available_versions' => $availableVersions,
            'inspectionStatus' => $inspectionStatus,
            'aiUnavailableCount' => $aiUnavailableCount,
            'activeInspection' => $inspectionPayload,
            'latestInspection' => $latestRun?->toStatusPayload(),
            'aiStatus' => [
                'text_available' => true,
                'all_exhausted' => false,
                'unavailable_rules_count' => 0,
                'message' => null,
            ],
            'aiConfig' => [
                'provider' => 'PubCheck 3.0',
                'model' => 'Deterministic PyMuPDF Engine',
                'text_model' => 'PubCheck Engine 2026',
                'vision_model' => 'PyMuPDF Layout Extractor',
            ],
            'pubcheckData' => $this->getPubCheckDataForVersion($versionModel),
        ]);
    }

    /**
     * Dapatkan hasil pemeriksaan audit deterministik lengkap dari pub-check (audit_engine.py).
     */
    protected function getPubCheckDataForVersion(DocumentVersion $versionModel): ?array
    {
        $jsonDir = storage_path('app/inspections');
        if (!is_dir($jsonDir)) {
            @mkdir($jsonDir, 0755, true);
        }
        $jsonFile = $jsonDir . "/pubcheck_{$versionModel->id}.json";
        if (file_exists($jsonFile)) {
            $content = file_get_contents($jsonFile);
            $decoded = json_decode($content, true);
            if (is_array($decoded) && isset($decoded['findings']) && count($decoded['findings']) > 0) {
                return $decoded;
            }
        }

        $path = $versionModel->path_file;
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return null;
        }

        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);
        if (!file_exists($fullPath)) {
            return null;
        }

        /** @var \App\Services\DeterministicPublicationInspectionService $service */
        $service = app(\App\Services\DeterministicPublicationInspectionService::class);
        $data = $service->inspect($fullPath, $versionModel->document?->judul ?? 'Publikasi BPS');

        if (is_array($data) && isset($data['findings']) && empty($data['error'])) {
            @file_put_contents($jsonFile, json_encode($data, JSON_UNESCAPED_UNICODE));
            return $data;
        }

        return null;
    }

    /**
     * Jalankan pemeriksaan AI untuk versi dokumen secara asynchronous (Background Job).
     * Endpoint ini TIDAK MEMBLOKIR HTTP request browser: job dibuat, dimasukkan antrean,
     * dan HTTP 202 / JSON langsung dikembalikan ke frontend.
     */
    public function runAiInspection(Request $request, Document $document, int $version)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        // 0. Guard Preprocessing: Hanya dokumen yang sudah selesai dipreprocess (ready) yang dapat diperiksa
        if (! $versionModel->canInspect()) {
            $msg = match ($versionModel->preprocessing_status) {
                DocumentVersion::PREPROCESS_PENDING => 'Dokumen sedang menunggu persiapan.',
                DocumentVersion::PREPROCESS_PROCESSING => 'Dokumen sedang dipersiapkan.',
                DocumentVersion::PREPROCESS_FAILED => 'Persiapan dokumen gagal. Periksa detail preprocessing.',
                DocumentVersion::PREPROCESS_CANCELLED => 'Persiapan dokumen dibatalkan.',
                default => 'Dokumen belum siap untuk diperiksa.',
            };

            return response()->json([
                'message' => $msg,
                'preprocessing_status' => $versionModel->preprocessing_status,
                'preprocessing_progress' => $versionModel->preprocessing_progress,
                'preprocessing_stage' => $versionModel->preprocessing_stage,
                'preprocessing_error' => $versionModel->preprocessing_error,
                'can_inspect' => false,
            ], 422);
        }

        // 1. Perlindungan Atomic Concurrency Lock: Cegah duplicate dispatch saat double-click atau multi-request
        $lock = Cache::lock("start_inspection_version_{$versionModel->id}", 15);

        try {
            $lock->block(3); // Tunggu hingga 3 detik bila ada request paralel
        } catch (Throwable $e) {
            $existingRun = InspectionRun::where('document_version_id', $versionModel->id)
                ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
                ->where('cancel_requested', false)
                ->latest('id')
                ->first();

            if ($existingRun) {
                return response()->json(array_merge([
                    'message' => 'Pemeriksaan dokumen sedang berjalan di latar belakang.',
                ], $existingRun->toStatusPayload()), 200);
            }

            return response()->json([
                'message' => 'Pemeriksaan sedang dipersiapkan oleh permintaan lain.',
            ], 429);
        }

        try {
            // 2. Cek apakah sudah ada inspection aktif yang belum dibatalkan untuk versi ini
            $existingRun = InspectionRun::where('document_version_id', $versionModel->id)
                ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
                ->where('cancel_requested', false)
                ->latest('id')
                ->first();

            if ($existingRun) {
                $payload = array_merge([
                    'message' => 'Pemeriksaan dokumen sedang berjalan di latar belakang.',
                ], $existingRun->toStatusPayload());

                if ($request->wantsJson()) {
                    return response()->json($payload, 200);
                }

                return redirect()->route('reviewer.workspace', [
                    'document' => $document->id,
                    'version' => $version,
                ])->with('active_inspection_id', $existingRun->id);
            }

            // 3. Buat record status pemeriksaan baru di database
            $run = InspectionRun::create([
                'document_id' => $document->id,
                'document_version_id' => $versionModel->id,
                'user_id' => auth()->id(),
                'status' => InspectionRun::STATUS_QUEUED,
                'progress' => 0,
                'current_stage' => 'Dalam antrean pemeriksaan',
                'pages_processed' => 0,
                'total_pages' => (int) ($versionModel->jumlah_halaman ?? 0),
                'cancel_requested' => false,
                'started_at' => now(),
                'heartbeat_at' => now(),
            ]);

            // Catat akun pemeriksa pada versi dokumen
            $versionModel->update([
                'reviewed_by' => auth()->id(),
            ]);

            // 4. Dispatch background job ke Laravel Queue (tidak memblokir HTTP worker)
            RunPublicationInspectionJob::dispatch($run->id);

            AuditLogService::info(
                'Pemeriksaan Publikasi Dimulai',
                "Menjalankan mesin evaluasi PubCheck untuk naskah \"{$document->judul}\" (versi v{$version}).",
                $document->doc_code ?? $document->kode,
                ['document_id' => $document->id, 'versi' => $version, 'run_id' => $run->id]
            );

            $payload = array_merge([
                'message' => 'Pemeriksaan dokumen berhasil dimasukkan ke antrean background.',
            ], $run->toStatusPayload());

            if ($request->wantsJson()) {
                return response()->json($payload, 202);
            }

            if ($request->boolean('redirect_to_workspace')) {
                return redirect()->route('reviewer.workspace', [
                    'document' => $document->id,
                    'version' => $version,
                ])->with('active_inspection_id', $run->id);
            }

            return redirect()->back()->with('active_inspection_id', $run->id);
        } finally {
            $lock->release();
        }
    }

    /**
     * Dapatkan status progres inspection terkini untuk versi dokumen (Polling Endpoint).
     */
    public function getInspectionStatus(Request $request, Document $document, int $version)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        $run = InspectionRun::where('document_version_id', $versionModel->id)
            ->latest('id')
            ->first();

        if (!$run) {
            return response()->json([
                'status' => 'none',
                'is_active' => false,
                'progress' => 0,
                'current_stage' => null,
                'pages_processed' => 0,
                'total_pages' => (int) ($versionModel->jumlah_halaman ?? 0),
            ]);
        }

        return response()->json($run->toStatusPayload());
    }

    /**
     * Dapatkan status progres inspection berdasarkan ID run.
     */
    public function getInspectionRunStatus(InspectionRun $inspectionRun)
    {
        return response()->json($inspectionRun->toStatusPayload());
    }

    /**
     * Batalkan pemeriksaan yang sedang berjalan untuk versi dokumen (Terminal Cancel).
     */
    public function cancelInspection(Request $request, Document $document, int $version)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        $run = InspectionRun::where('document_version_id', $versionModel->id)
            ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
            ->where('cancel_requested', false)
            ->latest('id')
            ->first();

        if (!$run) {
            return response()->json([
                'status' => 'not_running',
                'is_active' => false,
                'message' => 'Tidak ada pemeriksaan yang sedang berjalan.',
            ]);
        }

        $run->update([
            'cancel_requested' => true,
            'status' => InspectionRun::STATUS_CANCELLED,
            'current_stage' => 'Pemeriksaan dibatalkan oleh pengguna',
            'completed_at' => now(),
        ]);

        AuditLogService::warning(
            'Pemeriksaan Dibatalkan',
            "Membatalkan pemeriksaan naskah publikasi \"{$document->judul}\" (versi v{$version}).",
            $document->doc_code ?? $document->kode,
            ['document_id' => $document->id, 'versi' => $version, 'run_id' => $run->id]
        );

        // Hapus job dari antrean jika job masih berstatus queued
        try {
            DB::table('jobs')->where('payload', 'like', '%"inspectionRunId":' . $run->id . '%')->delete();
        } catch (Throwable $e) {
            Log::warning("Gagal menghapus job dari antrean: " . $e->getMessage());
        }

        // Release semua lock Gemini key yang mungkin dipegang
        try {
            app(GeminiKeyManager::class)->releaseAllHeldLocks();
        } catch (Throwable $e) {
            // ignore
        }

        return response()->json(array_merge($run->fresh()->toStatusPayload(), [
            'status' => 'cancelled',
            'is_active' => false,
            'message' => 'Pemeriksaan berhasil dibatalkan.',
        ]));
    }

    /**
     * Batalkan pemeriksaan berdasarkan ID run (Terminal Cancel).
     */
    public function cancelInspectionRun(InspectionRun $inspectionRun)
    {
        if ($inspectionRun->isActive()) {
            $inspectionRun->update([
                'cancel_requested' => true,
                'status' => InspectionRun::STATUS_CANCELLED,
                'current_stage' => 'Pemeriksaan dibatalkan oleh pengguna',
                'completed_at' => now(),
            ]);

            try {
                DB::table('jobs')->where('payload', 'like', '%"inspectionRunId":' . $inspectionRun->id . '%')->delete();
            } catch (Throwable $e) {
                Log::warning("Gagal menghapus job dari antrean: " . $e->getMessage());
            }

            try {
                app(GeminiKeyManager::class)->releaseAllHeldLocks();
            } catch (Throwable $e) {
                // ignore
            }
        }

        return response()->json(array_merge($inspectionRun->fresh()->toStatusPayload(), [
            'status' => 'cancelled',
            'is_active' => false,
            'message' => 'Pemeriksaan berhasil dibatalkan.',
        ]));
    }

    /**
     * Simpan hasil pemeriksaan final.
     */
    public function saveInspection(Request $request, Document $document, int $version)
    {
        $request->validate([
            'status' => 'required|in:selesai,perlu_perbaikan',
            'notes' => 'nullable|string',
            'confirm_partial' => 'nullable|boolean',
        ]);

        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        // 1. Guard Run Aktif: Tolak finalisasi jika masih ada inspection run yang sedang berjalan
        $activeRun = InspectionRun::where('document_version_id', $versionModel->id)
            ->whereIn('status', InspectionRun::ACTIVE_STATUSES)
            ->where('cancel_requested', false)
            ->exists();

        if ($activeRun) {
            return back()->withErrors([
                'finalization' => 'Pemeriksaan dokumen masih berjalan di latar belakang. Harap tunggu hingga selesai sebelum melakukan finalisasi.',
            ]);
        }

        $latestRun = InspectionRun::where('document_version_id', $versionModel->id)
            ->latest('id')
            ->first();
        $findingsCount = $versionModel->inspectionResults()->count();

        // 2. Guard Khusus untuk Finalisasi 'Selesai' (Kelulusan Publikasi)
        if ($request->status === 'selesai') {
            // Tolak jika belum ada hasil evaluasi yang valid
            if ($findingsCount === 0) {
                return back()->withErrors([
                    'finalization' => 'Belum ada hasil pemeriksaan yang valid untuk versi dokumen ini. Harap jalankan pemeriksaan AI terlebih dahulu sebelum menyelesaikan publikasi.',
                ]);
            }

            // Tolak jika run terakhir gagal
            if ($latestRun && $latestRun->status === InspectionRun::STATUS_FAILED) {
                return back()->withErrors([
                    'finalization' => 'Pemeriksaan terakhir berstatus Gagal. Harap periksa kembali atau jalankan ulang analisis AI sebelum menyelesaikan publikasi.',
                ]);
            }

            // Tolak jika run terakhir dibatalkan
            if ($latestRun && $latestRun->status === InspectionRun::STATUS_CANCELLED) {
                return back()->withErrors([
                    'finalization' => 'Pemeriksaan terakhir dibatalkan. Harap selesaikan proses pemeriksaan sebelum menyelesaikan publikasi.',
                ]);
            }

            // Cegah finalisasi selesai jika ada AI-dependent rules belum dievaluasi karena Gemini unavailable tanpa konfirmasi
            $aiUnavailableCount = $versionModel->inspectionResults()
                ->where(function ($q) {
                    $q->where('ai_provider', 'gemini_unavailable')
                      ->orWhere('catatan_ai', 'like', '%AI Text Gemini tidak tersedia%');
                })
                ->pluck('rule_code')
                ->unique()
                ->count();

            if ($aiUnavailableCount > 0 && !$request->boolean('confirm_partial')) {
                return back()->withErrors([
                    'finalization' => "Pemeriksaan berstatus PARTIAL. Terdapat {$aiUnavailableCount} aturan AI yang belum dievaluasi otomatis karena seluruh API Key Gemini mencapai kuota. Harap verifikasi aturan atau centang konfirmasi sebelum menyelesaikan publikasi.",
                ]);
            }

            // Guard Aturan Belum Dievaluasi: Tolak finalisasi jika masih ada aturan yang belum dievaluasi
            $hasUnevaluated = $versionModel->inspectionResults()
                ->where('status', 'Belum Dievaluasi')
                ->exists();

            if ($hasUnevaluated) {
                return back()->withErrors([
                    'finalization' => 'Publikasi masih memiliki aturan dengan status Belum Dievaluasi. Seluruh aturan yang berlaku harus dievaluasi sebelum menyelesaikan publikasi.',
                ]);
            }

            // Guard Kesesuaian Status Temuan: Jika ada temuan Tidak Sesuai (atau Verifikasi di luar unverified AI yang telah dikonfirmasi), tidak boleh 'selesai'
            $hasIssues = $versionModel->inspectionResults()
                ->where(function ($q) use ($request) {
                    $q->where('status', 'Tidak Sesuai');
                    if (!$request->boolean('confirm_partial')) {
                        $q->orWhere('status', 'Verifikasi');
                    } else {
                        $q->orWhere(function ($sub) {
                            $sub->where('status', 'Verifikasi')
                                ->where('ai_provider', '!=', 'gemini_unavailable')
                                ->where('catatan_ai', 'not like', '%AI Text Gemini tidak tersedia%');
                        });
                    }
                })
                ->exists();

            if ($hasIssues) {
                return back()->withErrors([
                    'finalization' => 'Publikasi masih memiliki temuan berstatus Tidak Sesuai atau Verifikasi. Dokumen tidak dapat difinalisasi sebagai "Selesai", pilih "Perlu Perbaikan".',
                ]);
            }
        }

        $versionModel->update([
            'status' => $request->status,
            'catatan_reviewer' => $request->notes,
            'reviewed_by' => auth()->id(),
        ]);

        // Update status dokumen parent jika versi ini adalah versi yang sedang aktif
        if ($document->versi == $version) {
            $document->update(['status' => $request->status]);
        }

        $finalStatusLabel = $request->status === 'selesai' ? 'Selesai (Publikasi Disetujui)' : 'Perlu Perbaikan (Revisi)';
        AuditLogService::success(
            'Finalisasi Pemeriksaan Dokumen',
            "Menyelesaikan evaluasi naskah \"{$document->judul}\" (versi v{$version}) dengan keputusan akhir: {$finalStatusLabel}.",
            $document->doc_code ?? $document->kode,
            ['document_id' => $document->id, 'versi' => $version, 'status' => $request->status, 'catatan' => $request->notes]
        );

        return redirect()->route('reviewer.dokumen.detail', $document->id)
            ->with('success', 'Hasil pemeriksaan berhasil disimpan.');
    }

    /**
     * Re-run inspection (Periksa Kembali dengan AI) - diproses asynchronous di background.
     */
    public function reInspect(Request $request, Document $document, int $version)
    {
        return $this->runAiInspection($request, $document, $version);
    }

    /**
     * Halaman terpisah khusus untuk membandingkan versi revisi dokumen.
     */
    public function compareVersions(Request $request, Document $document): Response
    {
        $allVersions = $document->versions()->orderBy('versi')->with('inspectionResults')->get();
        $availableVersions = $allVersions->map(function ($ver) use ($document) {
            $stats = $this->calculateRuleStats($ver->inspectionResults, $ver);
            $pubcheckMap = $this->loadPubcheckFindingsByRule($ver);

            return [
                'id' => $ver->id,
                'versi' => $ver->versi,
                'versiLabel' => 'v' . $ver->versi,
                'nama_file' => $ver->nama_file,
                'status' => $ver->status_label,
                'status_raw' => $ver->status,
                'jumlah_halaman' => $ver->jumlah_halaman ?? 150,
                'created_at' => $ver->created_at->format('d M Y H:i'),
                'keterangan' => $ver->keterangan ?? '-',
                'preprocessing_status' => $ver->preprocessing_status,
                'preprocessing_progress' => $ver->preprocessing_progress,
                'preprocessing_stage' => $ver->preprocessing_stage,
                'preprocessing_error' => $ver->preprocessing_error,
                'preprocessing_started_at' => $ver->preprocessing_started_at?->format('d M Y H:i'),
                'preprocessing_completed_at' => $ver->preprocessing_completed_at?->format('d M Y H:i'),
                'can_inspect' => $ver->canInspect(),
                'preview_url' => route('reviewer.dokumen.versi.preview', [$document->id, $ver->versi]),
                'download_url' => route('reviewer.dokumen.versi.download', [$document->id, $ver->versi]),
                'workspace_url' => route('reviewer.workspace', [$document->id, $ver->versi]),
                'stats' => $stats,
                'findings' => $ver->inspectionResults->map(function ($item) use ($pubcheckMap) {
                    $sev = $this->resolveFindingSeverity($item, $pubcheckMap);
                    $statusLabel = $this->resolveFindingStatusLabel($sev);

                    return [
                        'id' => 'R-' . $item->rule_code . ($item->id ? '-' . $item->id : ($item->halaman ? '-p' . $item->halaman : '')),
                        'ruleCode' => $item->rule_code,
                        'title' => $item->title,
                        'category' => $item->category,
                        'status' => $statusLabel,
                        'severity' => $sev,
                        'ruleDetail' => $item->rule_detail,
                        'halaman' => $item->halaman,
                        'ketentuanStandard' => $item->ketentuan_standard,
                        'temuanSistem' => $item->temuan_sistem,
                        'catatanAI' => $item->catatan_ai,
                        'evidenceType' => $item->evidence_type,
                        'evidenceData' => $item->evidence_data,
                        'isVerified' => (boolean) $item->is_verified,
                        'catatanPetugas' => $item->catatan_petugas,
                    ];
                })->values()->toArray(),
            ];
        })->values()->toArray();

        return Inertia::render('reviewer/BandingkanVersi', [
            'document' => [
                'id' => $document->id,
                'docCode' => $document->doc_code,
                'judul' => $document->judul,
                'versi' => 'v' . $document->versi,
                'detail_url' => route('reviewer.dokumen.detail', $document->id),
                'workspace_url' => route('reviewer.workspace', [$document->id, $document->versi]),
            ],
            'available_versions' => $availableVersions,
        ]);
    }

    /**
     * Menampilkan riwayat pemeriksaan dokumen beserta temuan hasil evaluasi dari sistem.
     */
    public function riwayat(Request $request): Response
    {
        $reviewerUser = auth()->user()?->role === 'reviewer'
            ? auth()->user()
            : User::where('role', 'reviewer')->first();
        $reviewerName = $reviewerUser ? $reviewerUser->name : 'Petugas Pemeriksa';

        $documents = Document::with(['versions.inspectionResults', 'uploader'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $formattedRiwayat = $documents->map(function ($doc) use ($reviewerName) {
            $latestVersion = $doc->versions->sortByDesc('versi')->first();
            $results = $latestVersion ? $latestVersion->inspectionResults : collect();

            $jsonFile = $latestVersion ? storage_path("app/inspections/pubcheck_{$latestVersion->id}.json") : null;
            $pubData = ($jsonFile && file_exists($jsonFile))
                ? (json_decode(file_get_contents($jsonFile), true) ?: [])
                : [];

            // Inisialisasi tahapan dinamis dari JSON hasil audit (jika tersedia) atau fallback 9 Tahapan Standar BPS 2023
            $stageNames = [
                1 => 'Tahap 1: Kerangka Acuan & Rubrik Pedoman Standar BPS 2023',
                2 => 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi Publikasi',
                3 => 'Tahap 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
                4 => 'Tahap 4: Pemeriksaan Kata Pengantar, Preface, Penjelasan Umum & Singkatan',
                5 => 'Tahap 5: Pemeriksaan Daftar Tabel, Gambar & Infografis',
                6 => 'Tahap 6: Pemeriksaan Batang Tubuh Publikasi (Seluruh Bab Sesuai Isi File)',
                7 => 'Tahap 7: Pemeriksaan Bagian Penutup & Daftar Pustaka',
                8 => 'Tahap 8: Analisis Validasi Silang Data & Deteksi Anomali',
                9 => 'Tahap 9: Rekapitulasi Evaluasi & Matriks Tindak Lanjut',
            ];

            $stageStats = [];
            if (!empty($pubData['stages']) && is_array($pubData['stages'])) {
                foreach ($pubData['stages'] as $sKey => $sInfo) {
                    $sNum = (int) ($sInfo['id'] ?? $sKey);
                    if ($sNum < 1) continue;
                    $tStr = $sInfo['title'] ?? ($stageNames[$sNum] ?? "Tahap {$sNum}");
                    $stageStats[$sNum] = [
                        'stage' => $sNum,
                        'title' => $tStr,
                        'bab' => $tStr,
                        'total' => 0,
                        'sesuai' => 0,
                        'kritis' => 0,
                        'mayor' => 0,
                        'minor' => 0,
                        'tidak_sesuai' => 0,
                        'verifikasi' => 0,
                        'compliant' => 0,
                        'nonCompliant' => 0,
                        'verification' => 0,
                        'status' => $sInfo['status'] ?? 'Selesai',
                    ];
                }
                ksort($stageStats);
            } else {
                for ($s = 1; $s <= 9; $s++) {
                    $stageStats[$s] = [
                        'stage' => $s,
                        'title' => $stageNames[$s],
                        'bab' => $stageNames[$s],
                        'total' => 0,
                        'sesuai' => 0,
                        'kritis' => 0,
                        'mayor' => 0,
                        'minor' => 0,
                        'tidak_sesuai' => 0,
                        'verifikasi' => 0,
                        'compliant' => 0,
                        'nonCompliant' => 0,
                        'verification' => 0,
                        'status' => 'Selesai',
                    ];
                }
            }

            $totalSesuai = 0;
            $totalTidakSesuai = 0;
            $totalVerifikasi = 0;
            $totalKritis = 0;
            $totalMayor = 0;
            $totalMinor = 0;

            // 1. Cek ketersediaan berkas audit JSON PubCheck
            if (!empty($pubData)) {
                $findings = $pubData['findings'] ?? [];

                foreach ($findings as $f) {
                    $st = (int) ($f['stage'] ?? 1);
                    if (!isset($stageStats[$st])) {
                        $st = array_key_first($stageStats) ?: 1;
                    }
                    $sev = strtolower($f['severity'] ?? 'minor');

                    if ($sev === 'kritis') {
                        $stageStats[$st]['kritis']++;
                        $totalKritis++;
                    } elseif ($sev === 'mayor') {
                        $stageStats[$st]['mayor']++;
                        $totalMayor++;
                    } else {
                        $stageStats[$st]['minor']++;
                        $totalMinor++;
                    }
                }

                foreach ($stageStats as $i => &$st) {
                    $findingsInStage = $st['kritis'] + $st['mayor'] + $st['minor'];
                    $baseline = match(true) {
                        $i === 1 => 4,
                        $i === 2 => 8,
                        $i === 3 => 11,
                        $i === 4 => 6,
                        $i === 5 => 5,
                        default => 5,
                    };
                    $st['total'] = max($baseline, $findingsInStage);
                    $st['sesuai'] = max(0, $st['total'] - $findingsInStage);
                    $st['tidak_sesuai'] = $st['kritis'] + $st['mayor'];
                    $st['verifikasi'] = $st['minor'];
                    $st['compliant'] = $st['sesuai'];
                    $st['nonCompliant'] = $st['tidak_sesuai'];
                    $st['verification'] = $st['verifikasi'];
                    if ($st['kritis'] > 0 || $st['mayor'] > 0) {
                        $st['status'] = 'Perlu Perbaikan';
                    } elseif ($st['minor'] > 0) {
                        $st['status'] = 'Catatan Minor';
                    } else {
                        $st['status'] = 'Selesai';
                    }
                }
                unset($st);

                $totalItem = array_sum(array_column($stageStats, 'total'));
                $totalSesuai = array_sum(array_column($stageStats, 'sesuai'));
                $totalTidakSesuai = $totalKritis + $totalMayor;
                $totalVerifikasi = $totalMinor;
            } elseif ($results->isNotEmpty()) {
                // 2. Fallback evaluasi aturan relasional DB jika JSON belum ada
                $groupedByRule = $results->groupBy('rule_code');
                foreach ($groupedByRule as $code => $items) {
                    $firstItem = $items->first();
                    $cat = strtolower($firstItem->category ?? '');

                    $targetStage = 6;
                    if (str_contains($cat, 'tahap 1') || str_contains($cat, 'kerangka')) $targetStage = 1;
                    elseif (str_contains($cat, 'tahap 2') || str_contains($cat, 'fisik') || str_contains($cat, 'anatomi')) $targetStage = 2;
                    elseif (str_contains($cat, 'tahap 3') || str_contains($cat, 'kover') || str_contains($cat, 'katalog') || str_starts_with($code, 'PUP-K')) $targetStage = 3;
                    elseif (str_contains($cat, 'tahap 4') || str_contains($cat, 'pengantar') || str_contains($cat, 'singkatan')) $targetStage = 4;
                    elseif (str_contains($cat, 'tahap 5') || str_contains($cat, 'daftar') || str_contains($cat, 'tabel') || str_contains($cat, 'gambar')) $targetStage = 5;
                    elseif (str_contains($cat, 'tahap 6') || str_contains($cat, 'batang tubuh') || (preg_match('/\bbab\s*\d+/', $cat) && !str_contains($cat, 'pustaka'))) $targetStage = 6;
                    elseif (str_contains($cat, 'tahap 7') || str_contains($cat, 'penutup') || str_contains($cat, 'pustaka')) $targetStage = 7;
                    elseif (str_contains($cat, 'tahap 8') || str_contains($cat, 'validasi') || str_contains($cat, 'anomali')) $targetStage = 8;
                    elseif (str_contains($cat, 'tahap 9') || str_contains($cat, 'rekapitulasi') || str_contains($cat, 'matriks')) $targetStage = 9;

                    $statuses = $items->pluck('status')->unique();
                    if ($statuses->contains('Tidak Sesuai')) {
                        $stageStats[$targetStage]['tidak_sesuai']++;
                        $stageStats[$targetStage]['mayor']++;
                        $totalTidakSesuai++;
                        $totalMayor++;
                    } elseif ($statuses->contains('Verifikasi')) {
                        $stageStats[$targetStage]['verifikasi']++;
                        $stageStats[$targetStage]['minor']++;
                        $totalVerifikasi++;
                        $totalMinor++;
                    } elseif ($statuses->contains('Sesuai')) {
                        $stageStats[$targetStage]['sesuai']++;
                        $totalSesuai++;
                    }
                }

                foreach ($stageStats as $i => &$st) {
                    $st['total'] = $st['sesuai'] + $st['tidak_sesuai'] + $st['verifikasi'];
                    $st['compliant'] = $st['sesuai'];
                    $st['nonCompliant'] = $st['tidak_sesuai'];
                    $st['verification'] = $st['verifikasi'];
                    if ($st['kritis'] > 0 || $st['mayor'] > 0) {
                        $st['status'] = 'Perlu Perbaikan';
                    } elseif ($st['minor'] > 0) {
                        $st['status'] = 'Catatan Minor';
                    } else {
                        $st['status'] = 'Selesai';
                    }
                }
                unset($st);

                $totalItem = $totalSesuai + $totalTidakSesuai + $totalVerifikasi;
            } else {
                $totalItem = 0;
            }

            // Rangkai timeline aktivitas kronologis
            $aktivitas = [];
            $uploaderName = $doc->uploader->name ?? 'Pengaju';

            $aktivitas[] = [
                'waktu' => $doc->created_at->format('d M Y H:i'),
                'actor' => $uploaderName,
                'action' => 'Mengajukan dokumen awal v1',
            ];

            foreach ($doc->versions->sortBy('versi') as $ver) {
                if ($ver->versi > 1) {
                    $aktivitas[] = [
                        'waktu' => $ver->created_at->format('d M Y H:i'),
                        'actor' => $uploaderName,
                        'action' => 'Mengunggah pembaruan berkas versi v' . $ver->versi . ($ver->keterangan ? ' (' . $ver->keterangan . ')' : ''),
                    ];
                }
            }

            if ($results->isNotEmpty() && $latestVersion) {
                $aktivitas[] = [
                    'waktu' => $latestVersion->created_at->addMinutes(1)->format('d M Y H:i'),
                    'actor' => 'System AI Engine',
                    'action' => 'Selesai mengevaluasi aturan pedoman (' . $totalItem . ' item dinilai)',
                ];
            }

            if ($doc->status === Document::STATUS_DIPERIKSA) {
                $aktivitas[] = [
                    'waktu' => $doc->updated_at->format('d M Y H:i'),
                    'actor' => $reviewerName,
                    'action' => 'Membuka workspace pemeriksaan dan sedang melakukan telaah',
                ];
            } elseif ($doc->status === Document::STATUS_PERBAIKAN) {
                $catatan = $latestVersion?->catatan_reviewer ? ' ("' . Str::limit($latestVersion->catatan_reviewer, 50) . '")' : '';
                $aktivitas[] = [
                    'waktu' => $doc->updated_at->format('d M Y H:i'),
                    'actor' => $reviewerName,
                    'action' => 'Menyelesaikan telaah: status ditetapkan Perlu Perbaikan' . $catatan,
                ];
            } elseif ($doc->status === Document::STATUS_SELESAI) {
                $aktivitas[] = [
                    'waktu' => $doc->updated_at->format('d M Y H:i'),
                    'actor' => $reviewerName,
                    'action' => 'Menyetujui publikasi: dokumen dinyatakan Sesuai Standar',
                ];
            }

            $currentVersionNum = $latestVersion ? $latestVersion->versi : $doc->versi;

            return [
                'id' => 'INS-' . str_pad($latestVersion ? $latestVersion->id : $doc->id, 3, '0', STR_PAD_LEFT),
                'docCode' => $doc->doc_code,
                'judul' => $doc->judul,
                'kategori' => 'Publikasi BPS',
                'pengaju' => $uploaderName,
                'instansi' => 'BPS',
                'petugas' => $reviewerName,
                'versi' => 'v' . $currentVersionNum,
                'versi_number' => $currentVersionNum,
                'halaman' => $latestVersion?->jumlah_halaman ?? $doc->jumlah_halaman ?? 0,
                'tanggal' => ($latestVersion?->created_at ?? $doc->created_at)->format('d M Y'),
                'waktu_pengajuan' => ($latestVersion?->created_at ?? $doc->created_at)->format('d M Y H:i'),
                'status' => $doc->status_label,
                'total_item' => $totalItem,
                'sesuai' => $totalSesuai,
                'tidak_sesuai' => $totalTidakSesuai,
                'verifikasi' => $totalVerifikasi,
                'kritis' => $totalKritis,
                'mayor' => $totalMayor,
                'minor' => $totalMinor,
                'stage_breakdown' => array_values($stageStats),
                'bab_breakdown' => array_values($stageStats),
                'aktivitas' => $aktivitas,
                'document_id' => $doc->id,
                'workspace_url' => route('reviewer.workspace', [$doc->id, $currentVersionNum]),
                'detail_url' => route('reviewer.dokumen.detail', $doc->id),
            ];
        });

        return Inertia::render('reviewer/Riwayat', [
            'riwayat' => $formattedRiwayat->values()->toArray(),
        ]);
    }

    /**
     * Hitung statistik kepatuhan berbasis UNIQUE RULE resmi dan temuan Kritis, Mayor, Minor.
     */
    private function calculateRuleStats($results, ?DocumentVersion $version = null): array
    {
        // Pisahkan temuan resmi dari kriteria tambahan berbasis AI agar skor resmi tetap murni
        $officialResults = $results->filter(function ($item) {
            return ($item->evidence_type ?? '') !== 'pemeriksaan_tambahan_ai'
                && ($item->category ?? '') !== 'Pemeriksaan Tambahan (AI)';
        });

        $groupedByRule = $officialResults->groupBy('rule_code');

        $sesuai = 0;
        $tidakSesuai = 0;
        $verifikasi = 0;
        $belumDievaluasi = 0;
        $tidakBerlaku = 0;

        foreach ($groupedByRule as $code => $items) {
            $statuses = $items->pluck('status')->unique();
            if ($statuses->contains('Tidak Sesuai')) {
                $tidakSesuai++;
            } elseif ($statuses->contains('Verifikasi')) {
                $verifikasi++;
            } elseif ($statuses->contains('Sesuai')) {
                $sesuai++;
            } elseif ($statuses->contains('Tidak Berlaku')) {
                $tidakBerlaku++;
            } else {
                $belumDievaluasi++;
            }
        }

        $parentRuleResults = $groupedByRule->count();
        $databaseRecords = $results->count();

        // Hitung temuan Kritis, Mayor, dan Minor dari pubcheck JSON atau evidence_data
        $kritis = 0;
        $mayor = 0;
        $minor = 0;

        $pubcheckData = null;
        if ($version) {
            $jsonFile = storage_path("app/inspections/pubcheck_{$version->id}.json");
            if (file_exists($jsonFile)) {
                $pubcheckData = @json_decode(file_get_contents($jsonFile), true);
            }
        }

        if (is_array($pubcheckData) && !empty($pubcheckData['findings'])) {
            foreach ($pubcheckData['findings'] as $f) {
                $sev = strtolower($f['severity'] ?? 'minor');
                if ($sev === 'kritis') {
                    $kritis++;
                } elseif ($sev === 'mayor') {
                    $mayor++;
                } else {
                    $minor++;
                }
            }
        } else {
            // Hitung dari database results
            foreach ($results as $row) {
                $evData = $row->evidence_data ?? [];
                if (!empty($evData['findings']) && is_array($evData['findings'])) {
                    foreach ($evData['findings'] as $cf) {
                        $sev = strtolower($cf['severity'] ?? 'minor');
                        if ($sev === 'kritis') $kritis++;
                        elseif ($sev === 'mayor') $mayor++;
                        else $minor++;
                    }
                } elseif (in_array($row->status, ['Tidak Sesuai', 'Verifikasi'])) {
                    $sev = strtolower($evData['severity'] ?? '');
                    if ($sev === 'kritis') {
                        $kritis++;
                    } elseif ($sev === 'mayor' || $row->status === 'Tidak Sesuai') {
                        $mayor++;
                    } else {
                        $minor++;
                    }
                }
            }
        }

        // Child findings
        $childFindingsCount = $kritis + $mayor + $minor;
        if ($childFindingsCount === 0) {
            $childFindingsCount = $tidakSesuai + $verifikasi;
        }

        // Observed Compliant Rate = compliant / (compliant + not_compliant)
        $decidableCount = $sesuai + $tidakSesuai;
        $score = $decidableCount > 0 ? round(($sesuai / $decidableCount) * 100) : 0;
        $observedCompliantRate = $decidableCount > 0 ? round(($sesuai / $decidableCount) * 100, 1) : 0;

        return [
            'total' => $parentRuleResults,
            'parent_rule_results' => $parentRuleResults,
            'child_findings' => $childFindingsCount,
            'database_records' => $databaseRecords,
            'evaluated' => $sesuai + $tidakSesuai + $verifikasi,
            'decidable_applicable_rules' => $decidableCount,
            'kritis' => $kritis,
            'mayor' => $mayor,
            'minor' => $minor,
            'total_temuan' => $kritis + $mayor + $minor,
            'sesuai' => $sesuai,
            'tidakSesuai' => $tidakSesuai,
            'verifikasi' => $verifikasi,
            'belumDievaluasi' => $belumDievaluasi,
            'tidakBerlaku' => $tidakBerlaku,
            'score' => $score,
            'observed_compliant_rate' => $observedCompliantRate,
        ];
    }



    /**
     * Muat pemetaan kode aturan ke tingkat keparahan resmi dari berkas PubCheck JSON.
     */
    private function loadPubcheckFindingsByRule(?DocumentVersion $version): array
    {
        if (!$version) return [];
        $jsonFile = storage_path("app/inspections/pubcheck_{$version->id}.json");
        if (!file_exists($jsonFile)) return [];
        $data = @json_decode(file_get_contents($jsonFile), true);
        if (!is_array($data) || empty($data['findings'])) return [];

        $map = [];
        foreach ($data['findings'] as $f) {
            $code = $f['rule_code'] ?? ($f['rule_id'] ?? '');
            if (!$code) continue;
            $sev = strtolower($f['severity'] ?? 'minor');
            if (!isset($map[$code])) {
                $map[$code] = $sev;
            } elseif ($sev === 'kritis') {
                $map[$code] = 'kritis';
            } elseif ($sev === 'mayor' && $map[$code] !== 'kritis') {
                $map[$code] = 'mayor';
            }
        }
        return $map;
    }

    /**
     * Tentukan tingkat keparahan (kritis, mayor, minor, sesuai) dari item temuan.
     */
    private function resolveFindingSeverity($item, ?array $pubcheckFindingsByRule = null): string
    {
        $ruleCode = $item->rule_code ?? '';
        if ($pubcheckFindingsByRule && isset($pubcheckFindingsByRule[$ruleCode])) {
            return $pubcheckFindingsByRule[$ruleCode];
        }

        $evData = $item->evidence_data ?? [];
        if (!empty($evData['severity'])) {
            $sev = strtolower($evData['severity']);
            if (in_array($sev, ['kritis', 'mayor', 'minor'])) {
                return $sev;
            }
        }
        if (!empty($evData['findings']) && is_array($evData['findings'])) {
            foreach ($evData['findings'] as $cf) {
                $sev = strtolower($cf['severity'] ?? '');
                if ($sev === 'kritis') return 'kritis';
                if ($sev === 'mayor') return 'mayor';
                if ($sev === 'minor') return 'minor';
            }
        }

        $rawStatus = $item->status ?? '';
        if ($rawStatus === 'Sesuai') {
            return 'sesuai';
        }
        if ($rawStatus === 'Tidak Berlaku') {
            return 'tidak_berlaku';
        }
        if ($rawStatus === 'Belum Dievaluasi') {
            return 'belum_dievaluasi';
        }

        if ($rawStatus === 'Tidak Sesuai') {
            return 'mayor';
        }

        return 'minor';
    }

    /**
     * Dapatkan label status ramah UI berbasis tingkat keparahan (Kritis, Mayor, Minor, Sesuai).
     */
    private function resolveFindingStatusLabel(string $severity): string
    {
        return match ($severity) {
            'kritis' => 'Kritis',
            'mayor' => 'Mayor',
            'minor' => 'Minor',
            'sesuai' => 'Sesuai',
            'tidak_berlaku' => 'Tidak Berlaku',
            'belum_dievaluasi' => 'Belum Dievaluasi',
            default => ucfirst($severity),
        };
    }
}

