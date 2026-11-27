<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UploadRevisionRequest;
use App\Jobs\DocumentPreprocessingJob;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    /**
     * Tampilkan dashboard pihak pengaju.
     */
    public function dashboard(Request $request): Response
    {
        $user = $request->user();

        $totalDokumen = Document::where('uploaded_by', $user->id)->count();
        $menunggu = Document::where('uploaded_by', $user->id)->where('status', Document::STATUS_MENUNGGU)->count();
        $diproses = Document::where('uploaded_by', $user->id)->where('status', Document::STATUS_DIPERIKSA)->count();
        $revisi = Document::where('uploaded_by', $user->id)->where('status', Document::STATUS_PERBAIKAN)->count();
        $selesai = Document::where('uploaded_by', $user->id)->where('status', Document::STATUS_SELESAI)->count();

        $dokumenTerbaru = Document::where('uploaded_by', $user->id)
            ->with(['versions'])
            ->orderByDesc('updated_at')
            ->take(5)
            ->get()
            ->map(function (Document $doc) {
                return [
                    'id' => $doc->id,
                    'nomor_dokumen' => $doc->doc_code,
                    'judul' => $doc->judul,
                    'versi' => 'v'.$doc->versi,
                    'jumlah_halaman' => $doc->jumlah_halaman ?? 0,
                    'ukuran_file' => $doc->formatted_file_size,
                    'status' => $doc->status_label,
                    'tanggal_ajukan' => $doc->created_at->format('d M Y, H:i'),
                ];
            });

        return Inertia::render('applicant/Dashboard', [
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
     * Tampilkan halaman form pengajuan dokumen.
     */
    public function create(): Response
    {
        return Inertia::render('applicant/AjukanDokumen');
    }

    /**
     * Simpan dokumen baru yang diajukan.
     *
     * Alur: Upload file → Simpan ke storage → Buat record document + version pertama → Dispatch DocumentPreprocessingJob
     */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('file');
        $user = $request->user();

        // Simpan file ke storage (private disk)
        $path = $file->store('documents/'.$user->id, 'local');

        $document = DB::transaction(function () use ($validated, $file, $path, $user) {
            // Buat record dokumen
            $document = Document::create([
                'doc_code' => Document::generateDocCode(),
                'judul' => $validated['judul'],
                'keterangan' => $validated['keterangan'] ?? null,
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType() ?? 'application/pdf',
                'versi' => 1,
                'status' => Document::STATUS_MENUNGGU,
                'uploaded_by' => $user->id,
            ]);

            // Buat record versi pertama dengan status preprocessing pending
            $version = DocumentVersion::create([
                'document_id' => $document->id,
                'versi' => 1,
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType() ?? 'application/pdf',
                'keterangan' => $validated['keterangan'] ?? 'Pengajuan berkas awal naskah publikasi.',
                'status' => Document::STATUS_MENUNGGU,
                'preprocessing_status' => DocumentVersion::PREPROCESS_PENDING,
                'preprocessing_progress' => 0,
                'cancel_requested' => false,
                'uploaded_by' => $user->id,
            ]);

            // Dispatch DocumentPreprocessingJob setelah transaksi database berhasil di-commit
            DocumentPreprocessingJob::dispatch($version->id)->afterCommit();

            AuditLogService::success(
                'Pengajuan Dokumen Baru',
                "Mengunggah naskah publikasi \"{$document->judul}\" (versi v1).",
                $document->doc_code ?? $document->kode,
                $user,
                ['document_id' => $document->id, 'nama_file' => $file->getClientOriginalName()]
            );

            return $document;
        });

        return redirect()
            ->route('applicant.dokumen.show', $document->id)
            ->with('success', 'Dokumen berhasil diajukan dan sedang diproses di latar belakang.');
    }

    /**
     * Tampilkan daftar dokumen milik user yang login.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $documents = Document::where('uploaded_by', $user->id)
            ->with(['versions.reviewer', 'versions.inspectionRuns.user'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (Document $doc) {
                $latestVersion = $doc->versions->sortByDesc('versi')->first();
                return [
                    'id' => $doc->id,
                    'docCode' => $doc->doc_code,
                    'judul' => $doc->judul,
                    'versi' => 'v'.$doc->versi,
                    'halaman' => $doc->jumlah_halaman ?? 0,
                    'ukuran' => $doc->formatted_file_size,
                    'tanggal_ajukan' => $doc->created_at->format('d M Y'),
                    'tanggal_update' => $doc->updated_at->format('d M Y H:i'),
                    'status' => $doc->status_label,
                    'pemeriksa' => $latestVersion?->reviewer_name ?? $latestVersion?->reviewer?->name ?? 'Belum diperiksa',
                    'pemeriksa_email' => $latestVersion?->reviewer?->email,
                ];
            });

        return Inertia::render('applicant/DokumenSaya', [
            'documents' => $documents,
        ]);
    }

    /**
     * Tampilkan detail dokumen beserta riwayat versi.
     */
    public function show(Document $document, Request $request): Response
    {
        // Pastikan dokumen milik user yang login
        if ($document->uploaded_by !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        // Load semua versi dokumen beserta data reviewer/pemeriksa
        $versions = $document->versions()
            ->with(['uploader', 'reviewer', 'inspectionRuns.user'])
            ->get()
            ->map(function (DocumentVersion $ver) {
                return [
                    'id' => 'v'.$ver->versi,
                    'versi' => 'v'.$ver->versi,
                    'nama_file' => $ver->nama_file,
                    'tipe' => 'PDF',
                    'halaman' => $ver->jumlah_halaman ? $ver->jumlah_halaman.' Halaman' : '- Halaman',
                    'ukuran' => $ver->formatted_file_size,
                    'waktu_upload' => $ver->created_at->format('d M Y H:i'),
                    'status' => $ver->status_label,
                    'keterangan' => $ver->keterangan ?? '',
                    'catatan_reviewer' => $ver->catatan_reviewer,
                    'pengunggah' => $ver->uploader->name ?? 'Unknown',
                    'pemeriksa' => $ver->reviewer_name ?? $ver->reviewer?->name ?? 'Belum diperiksa',
                    'pemeriksa_email' => $ver->reviewer?->email,
                ];
            });

        $data = [
            'id' => $document->id,
            'docCode' => $document->doc_code,
            'judul' => $document->judul,
            'pengaju_nama' => $document->uploader->name ?? '',
            'pengaju_email' => $document->uploader->email ?? '',
            'tanggal_pengajuan' => $document->created_at->format('d M Y H:i'),
            'riwayat_versi' => $versions,
        ];

        return Inertia::render('applicant/DokumenDetail', [
            'document' => $data,
        ]);
    }

    /**
     * Upload revisi dokumen (versi baru).
     *
     * Syarat: Status versi terakhir harus 'perlu_perbaikan' dan
     *         tidak ada versi yang masih menunggu/sedang diperiksa.
     */
    public function uploadRevision(UploadRevisionRequest $request, Document $document): RedirectResponse
    {
        // Cek apakah ada versi yang masih pending
        $hasPending = $document->versions()
            ->whereIn('status', [Document::STATUS_MENUNGGU, Document::STATUS_DIPERIKSA])
            ->exists();

        if ($hasPending) {
            return back()->withErrors([
                'file' => 'Masih ada versi yang sedang dalam proses pemeriksaan. Tunggu hingga selesai sebelum mengajukan revisi.',
            ]);
        }

        // Cek apakah versi terakhir berstatus perlu_perbaikan
        $latestVersion = $document->versions()->orderByDesc('versi')->first();
        if (! $latestVersion || $latestVersion->status !== Document::STATUS_PERBAIKAN) {
            return back()->withErrors([
                'file' => 'Revisi hanya dapat diunggah jika versi terakhir berstatus "Perlu Perbaikan".',
            ]);
        }

        $file = $request->file('file');
        $user = $request->user();

        // Simpan file baru ke storage
        $path = $file->store('documents/'.$user->id, 'local');

        $maxVersion = (int) ($document->versions()->max('versi') ?? $document->versi);
        $newVersionNumber = $maxVersion + 1;

        return DB::transaction(function () use ($request, $document, $file, $path, $user, $newVersionNumber) {
            // Buat record versi baru dengan preprocessing pending
            $version = DocumentVersion::create([
                'document_id' => $document->id,
                'versi' => $newVersionNumber,
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType() ?? 'application/pdf',
                'keterangan' => $request->validated()['keterangan'] ?? 'Versi perbaikan diajukan oleh pengaju.',
                'status' => Document::STATUS_MENUNGGU,
                'preprocessing_status' => DocumentVersion::PREPROCESS_PENDING,
                'preprocessing_progress' => 0,
                'cancel_requested' => false,
                'uploaded_by' => $user->id,
            ]);

            // Update dokumen induk ke versi terbaru
            $document->update([
                'nama_file' => $file->getClientOriginalName(),
                'path_file' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType() ?? 'application/pdf',
                'versi' => $newVersionNumber,
                'status' => Document::STATUS_MENUNGGU,
            ]);

            // Dispatch DocumentPreprocessingJob untuk versi baru ini setelah transaksi di-commit
            DocumentPreprocessingJob::dispatch($version->id)->afterCommit();

            AuditLogService::info(
                'Pengunggahan Revisi Dokumen',
                "Mengunggah berkas revisi versi v{$newVersionNumber} untuk publikasi \"{$document->judul}\".",
                $document->doc_code ?? $document->kode,
                $user,
                ['document_id' => $document->id, 'versi' => $newVersionNumber, 'nama_file' => $file->getClientOriginalName()]
            );

            return redirect()
                ->route('applicant.dokumen.show', $document->id)
                ->with('success', 'Naskah revisi (v'.$newVersionNumber.') berhasil diunggah dan sedang diproses.');
        });
    }

    /**
     * Update keterangan versi dokumen (edit versi yang masih menunggu pemeriksaan).
     */
    public function updateVersion(Request $request, Document $document, int $version): RedirectResponse
    {
        // Pastikan milik user
        if ($document->uploaded_by !== $request->user()->id) {
            abort(403);
        }

        // Cari versi dokumen berdasarkan nomor versi
        $version = $document->versions()->where('versi', $version)->firstOrFail();

        // Hanya bisa edit jika masih menunggu pemeriksaan
        if ($version->status !== Document::STATUS_MENUNGGU) {
            return back()->withErrors([
                'keterangan' => 'Hanya versi yang berstatus "Menunggu Pemeriksaan" yang dapat diedit.',
            ]);
        }

        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:51200'],
        ]);

        return DB::transaction(function () use ($validated, $request, $document, $version) {
            // Jika ada file baru, ganti file
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $user = $request->user();

                // Hapus file lama
                Storage::disk('local')->delete($version->path_file);

                // Simpan file baru
                $path = $file->store('documents/'.$user->id, 'local');

                $version->update([
                    'nama_file' => $file->getClientOriginalName(),
                    'path_file' => $path,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType() ?? 'application/pdf',
                    'file_hash' => null,
                    'jumlah_halaman' => null,
                    'preprocessing_status' => DocumentVersion::PREPROCESS_PENDING,
                    'preprocessing_progress' => 0,
                    'preprocessing_started_at' => null,
                    'preprocessing_completed_at' => null,
                    'cancel_requested' => false,
                ]);

                // Update juga di dokumen induk jika ini versi terakhir
                if ($version->versi === $document->versi) {
                    $document->update([
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $path,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType() ?? 'application/pdf',
                    ]);
                }

                DocumentPreprocessingJob::dispatch($version->id)->afterCommit();
            }

            $version->update([
                'keterangan' => $validated['keterangan'] ?? $version->keterangan,
            ]);

            return redirect()
                ->route('applicant.dokumen.show', $document->id)
                ->with('success', 'Versi dokumen berhasil diperbarui.');
        });
    }

    /**
     * Hapus versi dokumen (hanya jika masih menunggu pemeriksaan).
     */
    public function deleteVersion(Request $request, Document $document, int $version): RedirectResponse
    {
        // Pastikan milik user
        if ($document->uploaded_by !== $request->user()->id) {
            abort(403);
        }

        // Cari versi dokumen berdasarkan nomor versi
        $version = $document->versions()->where('versi', $version)->firstOrFail();

        // Hanya bisa hapus jika masih menunggu pemeriksaan
        if ($version->status !== Document::STATUS_MENUNGGU) {
            return back()->withErrors([
                'version' => 'Hanya versi yang berstatus "Menunggu Pemeriksaan" yang dapat dihapus.',
            ]);
        }

        $totalVersions = $document->versions()->count();

        return DB::transaction(function () use ($document, $version, $totalVersions) {
            // Hapus file dari storage
            Storage::disk('local')->delete($version->path_file);

            // Hapus record
            $version->delete();

            if ($totalVersions <= 1) {
                // Jika ini versi satu-satunya, hapus juga dokumen utamanya
                $document->delete();
                return redirect()
                    ->route('applicant.dokumen')
                    ->with('success', 'Dokumen berhasil dihapus karena semua versi telah dibatalkan.');
            }

            // Update dokumen induk ke versi sebelumnya
            $latestVersion = $document->versions()->first();
            if ($latestVersion) {
                $document->update([
                    'nama_file' => $latestVersion->nama_file,
                    'path_file' => $latestVersion->path_file,
                    'file_size' => $latestVersion->file_size,
                    'mime_type' => $latestVersion->mime_type,
                    'versi' => $latestVersion->versi,
                    'status' => $latestVersion->status,
                    'jumlah_halaman' => $latestVersion->jumlah_halaman,
                ]);
            }

            return redirect()
                ->route('applicant.dokumen.show', $document->id)
                ->with('success', 'Versi dokumen berhasil dihapus.');
        });
    }

    /**
     * Tampilkan halaman hasil pemeriksaan dokumen dengan data riil audit PubCheck 3.0.
     */
    public function hasilPemeriksaan(Document $document, Request $request): Response
    {
        if ($document->uploaded_by !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        $document->load(['versions.inspectionResults', 'versions.reviewer', 'versions.inspectionRuns.user', 'uploader']);

        // Pilih versi yang diminta via query string (?versi=2) atau versi terbaru
        $requestedVersion = $request->query('versi');
        $allVersions = $document->versions->sortByDesc('versi');

        $activeVersion = $requestedVersion
            ? $document->versions->firstWhere('versi', (int) $requestedVersion)
            : $allVersions->first();

        if (!$activeVersion) {
            $activeVersion = $allVersions->first();
        }

        $results = $activeVersion ? $activeVersion->inspectionResults : collect();

        $jsonFile = $activeVersion ? storage_path("app/inspections/pubcheck_{$activeVersion->id}.json") : null;
        $pubData = ($jsonFile && file_exists($jsonFile))
            ? (json_decode(file_get_contents($jsonFile), true) ?: [])
            : [];

        // Inisialisasi tahapan dinamis dari JSON hasil audit (jika ada), atau fallback 9 Tahapan Standar BPS 2023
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

        $stages = [];
        if (!empty($pubData['stages']) && is_array($pubData['stages'])) {
            foreach ($pubData['stages'] as $sKey => $sInfo) {
                $sNum = (int) ($sInfo['id'] ?? $sKey);
                if ($sNum < 1) continue;
                $stages[$sNum] = [
                    'stage' => $sNum,
                    'title' => $sInfo['title'] ?? ($stageNames[$sNum] ?? "Tahap {$sNum}"),
                    'page_range' => $sInfo['page_range'] ?? '',
                    'details' => $sInfo['details'] ?? [],
                    'total' => 0,
                    'sesuai' => 0,
                    'kritis' => 0,
                    'mayor' => 0,
                    'minor' => 0,
                    'status' => $sInfo['status'] ?? 'Selesai',
                    'summary' => $sInfo['summary'] ?? 'Tahapan pemeriksaan telah dievaluasi.',
                ];
            }
            ksort($stages);
        } else {
            for ($s = 1; $s <= 9; $s++) {
                $stages[$s] = [
                    'stage' => $s,
                    'title' => $stageNames[$s],
                    'page_range' => '',
                    'total' => 0,
                    'sesuai' => 0,
                    'kritis' => 0,
                    'mayor' => 0,
                    'minor' => 0,
                    'status' => 'Selesai',
                    'summary' => 'Tahapan pemeriksaan telah dievaluasi.',
                ];
            }
        }

        $findings = [];
        $ruleEvaluations = [];
        $reportTxt = '';

        if (!empty($pubData)) {
            $rawFindings = $pubData['findings'] ?? [];
            $reportTxt = $pubData['report_txt'] ?? '';
            $rawEvaluations = $pubData['rule_evaluations'] ?? [];

            foreach ($rawFindings as $idx => $f) {
                $st = (int) ($f['stage'] ?? 1);
                if (!isset($stages[$st])) {
                    $st = array_key_first($stages) ?: 1;
                }
                $sev = strtolower($f['severity'] ?? 'minor');
                if (!in_array($sev, ['kritis', 'mayor', 'minor'])) $sev = 'minor';

                $cleanRuleCode = preg_replace('/^PUP-/i', '', (string) ($f['rule_code'] ?? $f['rule_id'] ?? ''));

                $findings[] = [
                    'id' => $f['id'] ?? ('F-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT)),
                    'stage' => $st,
                    'stage_title' => $stages[$st]['title'] ?? "Tahap {$st}",
                    'section' => $f['section'] ?? '',
                    'severity' => $sev,
                    'rule_code' => $cleanRuleCode,
                    'category' => $f['category'] ?? ($stages[$st]['title'] ?? ''),
                    'title' => $f['title'] ?? 'Catatan Evaluasi Publikasi',
                    'description' => $f['description'] ?? '',
                    'recommendation' => $f['recommendation'] ?? 'Lakukan penyesuaian naskah sesuai Pedoman BPS 2023.',
                    'page_pdf' => $f['page_pdf'] ?? 1,
                    'page_book' => $f['page_book'] ?? null,
                    'evidence_snippet' => $f['evidence_snippet'] ?? null,
                    'occurrence_count' => $f['occurrence_count'] ?? null,
                    'pages_list' => $f['pages_list'] ?? null,
                    'occurrences' => $f['occurrences'] ?? null,
                ];

                if ($sev === 'kritis') {
                    $stages[$st]['kritis']++;
                } elseif ($sev === 'mayor') {
                    $stages[$st]['mayor']++;
                } else {
                    $stages[$st]['minor']++;
                }
            }

            foreach ($stages as $i => &$st) {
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
                if ($st['kritis'] > 0 || $st['mayor'] > 0) {
                    $st['status'] = 'Perlu Perbaikan';
                    $st['summary'] = "Ditemukan {$findingsInStage} catatan evaluasi yang memerlukan perbaikan format naskah.";
                } elseif ($st['minor'] > 0) {
                    $st['status'] = 'Catatan Minor';
                    $st['summary'] = "Ditemukan {$findingsInStage} catatan minor untuk penyempurnaan tipografi/kelengkapan.";
                } else {
                    $st['status'] = 'Selesai';
                    $st['summary'] = "Seluruh indikator pemeriksaan pada tahap ini telah memenuhi ketentuan baku.";
                }
            }
            unset($st);

            // Olah rule evaluations untuk tab aturan yang lolos / diperiksa
            foreach ($rawEvaluations as $rc => $eval) {
                $cleanCode = preg_replace('/^PUP-/i', '', (string) $rc);
                $ruleEvaluations[] = [
                    'rule_code' => $cleanCode,
                    'title' => $eval['rule_title'] ?? $cleanCode,
                    'category' => $eval['rule_category'] ?? '',
                    'status' => $eval['status'] ?? 'Sesuai',
                    'standard' => $eval['standard'] ?? '',
                    'finding' => $eval['finding'] ?? '',
                    'recommendation' => $eval['recommendation'] ?? '',
                ];
            }
        } elseif ($results->isNotEmpty()) {
            // Fallback DB inspectionResults
            foreach ($results as $idx => $r) {
                $st = 6;
                $cat = strtolower($r->category ?? '');
                $code = (string) $r->rule_code;
                if (str_contains($cat, 'tahap 1') || str_contains($cat, 'kerangka')) $st = 1;
                elseif (str_contains($cat, 'tahap 2') || str_contains($cat, 'fisik') || str_contains($cat, 'anatomi')) $st = 2;
                elseif (str_contains($cat, 'tahap 3') || str_contains($cat, 'kover') || str_contains($cat, 'katalog') || str_starts_with($code, 'K')) $st = 3;
                elseif (str_contains($cat, 'tahap 4') || str_contains($cat, 'pengantar') || str_contains($cat, 'singkatan') || str_starts_with($code, 'P')) $st = 4;
                elseif (str_contains($cat, 'tahap 5') || str_contains($cat, 'daftar') || str_contains($cat, 'tabel') || str_contains($cat, 'gambar') || str_starts_with($code, 'D')) $st = 5;
                elseif (str_contains($cat, 'tahap 6') || str_contains($cat, 'batang tubuh') || preg_match('/\bbab\s*\d+/', $cat) || str_starts_with($code, 'B')) $st = str_contains($cat, 'pustaka') ? 7 : 6;
                elseif (str_contains($cat, 'tahap 7') || str_contains($cat, 'penutup') || str_contains($cat, 'pustaka')) $st = 7;
                elseif (str_contains($cat, 'tahap 8') || str_contains($cat, 'validasi') || str_contains($cat, 'anomali') || str_starts_with($code, 'X')) $st = 8;
                elseif (str_contains($cat, 'tahap 9') || str_contains($cat, 'rekapitulasi') || str_contains($cat, 'matriks') || str_starts_with($code, 'R')) $st = 9;

                $cleanCode = preg_replace('/^PUP-/i', '', $code);

                $ruleEvaluations[] = [
                    'rule_code' => $cleanCode,
                    'title' => $r->title,
                    'category' => $r->category,
                    'status' => $r->status,
                    'standard' => $r->ketentuan_standard ?? '',
                    'finding' => $r->temuan_sistem ?? '',
                    'recommendation' => $r->catatan_ai ?? '',
                ];

                if ($r->status === 'Tidak Sesuai') {
                    $sev = 'mayor';
                    $stages[$st]['mayor']++;
                    $findings[] = [
                        'id' => 'F-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT),
                        'stage' => $st,
                        'stage_title' => $stageNames[$st],
                        'section' => $r->category ?? '',
                        'severity' => $sev,
                        'rule_code' => $cleanCode,
                        'category' => $r->category,
                        'title' => $r->title,
                        'description' => $r->temuan_sistem ?: 'Ditemukan ketidaksesuaian dengan standar pedoman.',
                        'recommendation' => $r->catatan_ai ?: 'Lakukan perbaikan format naskah.',
                        'page_pdf' => $r->halaman ?: 1,
                        'page_book' => null,
                        'evidence_snippet' => null,
                    ];
                } elseif ($r->status === 'Verifikasi') {
                    $stages[$st]['minor']++;
                    $findings[] = [
                        'id' => 'F-' . str_pad($idx + 1, 3, '0', STR_PAD_LEFT),
                        'stage' => $st,
                        'stage_title' => $stageNames[$st],
                        'section' => $r->category ?? '',
                        'severity' => 'minor',
                        'rule_code' => $cleanCode,
                        'category' => $r->category,
                        'title' => $r->title,
                        'description' => $r->temuan_sistem ?: 'Perlu verifikasi manual oleh petugas pemeriksa.',
                        'recommendation' => $r->catatan_ai ?: 'Periksa kembali kesesuaian format.',
                        'page_pdf' => $r->halaman ?: 1,
                        'page_book' => null,
                        'evidence_snippet' => null,
                    ];
                } else {
                    $stages[$st]['sesuai']++;
                }
            }

            foreach ($stages as $i => &$st) {
                $st['total'] = $st['sesuai'] + $st['kritis'] + $st['mayor'] + $st['minor'];
                if ($st['kritis'] > 0 || $st['mayor'] > 0) {
                    $st['status'] = 'Perlu Perbaikan';
                    $st['summary'] = "Ditemukan " . ($st['kritis'] + $st['mayor'] + $st['minor']) . " catatan evaluasi.";
                } elseif ($st['minor'] > 0) {
                    $st['status'] = 'Catatan Minor';
                    $st['summary'] = "Ditemukan " . $st['minor'] . " catatan minor.";
                } else {
                    $st['status'] = 'Selesai';
                    $st['summary'] = "Seluruh indikator pemeriksaan pada tahap ini telah sesuai.";
                }
            }
            unset($st);
        }

        $totalKritis = count(array_filter($findings, fn($f) => $f['severity'] === 'kritis'));
        $totalMayor = count(array_filter($findings, fn($f) => $f['severity'] === 'mayor'));
        $totalMinor = count(array_filter($findings, fn($f) => $f['severity'] === 'minor'));
        $totalFindings = count($findings);

        $totalEvaluated = array_sum(array_column($stages, 'total'));
        $totalCompliant = array_sum(array_column($stages, 'sesuai'));

        $skorKepatuhan = $totalEvaluated > 0
            ? (int) round(($totalCompliant / $totalEvaluated) * 100)
            : ($totalFindings === 0 && $document->status === Document::STATUS_SELESAI ? 100 : 0);

        // Petugas reviewer yang menangani versi ini
        $reviewerName = $activeVersion?->reviewer_name
            ?? $activeVersion?->reviewer?->name
            ?? 'Belum diperiksa';

        $catatanReviewer = $activeVersion?->catatan_reviewer
            ?: ($totalKritis > 0 || $totalMayor > 0
                ? 'Naskah publikasi memiliki catatan evaluasi kritis/mayor yang perlu disesuaikan sebelum diterbitkan. Silakan periksa rekomendasi perbaikan pada masing-masing temuan di bawah ini.'
                : 'Pemeriksaan publikasi telah selesai dan dinyatakan sesuai standar Pedoman Pembuatan Publikasi BPS 2023.');

        return Inertia::render('applicant/HasilPemeriksaan', [
            'document' => [
                'id' => $document->id,
                'docCode' => $document->doc_code,
                'judul' => $document->judul,
                'nama_file' => $activeVersion?->nama_file ?? $document->nama_file,
                'jumlah_halaman' => $activeVersion?->jumlah_halaman ?? $document->jumlah_halaman ?? 0,
                'ukuran_file' => $activeVersion?->formatted_file_size ?? $document->formatted_file_size ?? '0 MB',
                'status' => $document->status_label,
                'status_raw' => $document->status,
                'versi' => 'v' . ($activeVersion ? $activeVersion->versi : $document->versi),
                'versi_number' => $activeVersion ? $activeVersion->versi : $document->versi,
                'waktu_pengajuan' => ($activeVersion?->created_at ?? $document->created_at)->format('d M Y H:i'),
                'waktu_pemeriksaan' => $activeVersion?->updated_at->format('d M Y H:i') ?? '-',
                'reviewer_nama' => $reviewerName,
                'catatan_reviewer' => $catatanReviewer,
                'all_versions' => $allVersions->map(fn($v) => [
                    'versi' => 'v' . $v->versi,
                    'versi_number' => $v->versi,
                    'created_at' => $v->created_at->format('d M Y H:i'),
                    'status' => $v->status_label,
                    'pemeriksa' => $v->reviewer_name ?? $v->reviewer?->name ?? 'Belum diperiksa',
                ])->values()->all(),
            ],
            'summary' => [
                'skor_kepatuhan' => $skorKepatuhan,
                'total_indikator' => $totalEvaluated,
                'sesuai' => $totalCompliant,
                'kritis' => $totalKritis,
                'mayor' => $totalMayor,
                'minor' => $totalMinor,
                'total_temuan' => $totalFindings,
            ],
            'stages' => array_values($stages),
            'findings' => $findings,
            'rule_evaluations' => $ruleEvaluations,
            'report_txt' => $reportTxt,
        ]);
    }

    /**
     * Unduh file versi dokumen.
     */
    public function downloadVersion(Request $request, Document $document, int $version)
    {
        // Pastikan milik user
        if ($document->uploaded_by !== $request->user()->id) {
            abort(403);
        }

        // Cari versi dokumen berdasarkan nomor versi
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();

        $path = $versionModel->path_file;

        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('local')->download($path, $versionModel->nama_file);
    }
}
