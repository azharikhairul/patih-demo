<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\AiConsultationService;
use App\Services\AiInspectionService;
use App\Services\DeterministicPublicationInspectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\Process\Process;

class PubCheckController extends Controller
{
    protected array $tahapanCatalog = [
        1 => [
            'id' => 1,
            'title' => 'Tahapan 1: Kerangka Acuan & Rubrik Pedoman Standar BPS 2023',
            'filename' => 'tahapan_1_kerangka_acuan_dan_pedoman.txt',
            'summary' => 'Menyiapkan matriks rubrik evaluasi 5 dimensi sesuai Pedoman Pembuatan Publikasi BPS 2023.',
            'badge' => 'Pedoman & Rubrik',
        ],
        2 => [
            'id' => 2,
            'title' => 'Tahapan 2: Inventarisasi Struktur Fisik, Halaman & Anatomi',
            'filename' => 'tahapan_2_inventarisasi_struktur_dan_halaman_publikasi.txt',
            'summary' => 'Inventarisasi total halaman, pemetaan preliminaries (angka romawi), dan batang tubuh (angka arab).',
            'badge' => 'Struktur & Halaman',
        ],
        3 => [
            'id' => 3,
            'title' => 'Tahapan 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
            'filename' => 'tahapan_3_pemeriksaan_kover_katalog_tim_kontributor.txt',
            'summary' => 'Pemeriksaan kover depan/belakang, residu master template XXXXX, logo BPS, KDT, dan tim penyusun.',
            'badge' => 'Kover & Prelim',
        ],
        4 => [
            'id' => 4,
            'title' => 'Tahapan 4: Pemeriksaan Kata Pengantar, Preface, Penjelasan Umum & Singkatan',
            'filename' => 'tahapan_4_pemeriksaan_kata_pengantar_dan_daftar_awal.txt',
            'summary' => 'Pemeriksaan ruang tanda tangan pejabat, tanggal rilis, ejaan dwibahasa, satuan SI (kWh), dan singkatan.',
            'badge' => 'Kata Pengantar & Singkatan',
        ],
        5 => [
            'id' => 5,
            'title' => 'Tahapan 5: Pemeriksaan Daftar Tabel, Gambar & Infografis',
            'filename' => 'tahapan_5_pemeriksaan_daftar_tabel_daftar_gambar_dan_infografis.txt',
            'summary' => 'Sinkronisasi 100% nomor halaman Daftar Isi/Tabel/Gambar dengan naskah fisik dan format infografis.',
            'badge' => 'Daftar & Infografis',
        ],
        6 => [
            'id' => 6,
            'title' => 'Tahapan 6: Pemeriksaan Batang Tubuh Publikasi (Seluruh Bab Sesuai Isi File)',
            'filename' => 'tahapan_6_pemeriksaan_bab1_sd_bab4.txt',
            'summary' => 'Evaluasi adaptif seluruh bab aktual pada dokumen (tanpa patokan jumlah bab tetap).',
            'badge' => 'Batang Tubuh',
        ],
        7 => [
            'id' => 7,
            'title' => 'Tahapan 7: Pemeriksaan Bagian Penutup & Daftar Pustaka',
            'filename' => 'tahapan_7_pemeriksaan_bab5_sd_bab8_dan_daftar_pustaka.txt',
            'summary' => 'Evaluasi rujukan sitasi Daftar Pustaka (CMS), running title penutup, dan kelengkapan akhir.',
            'badge' => 'Penutup & Pustaka',
        ],
        8 => [
            'id' => 8,
            'title' => 'Tahapan 8: Analisis Validasi Silang Data & Deteksi Anomali',
            'filename' => 'tahapan_8_analisis_validasi_silang_dan_anomali_data.txt',
            'summary' => 'Rekonsiliasi silang matematis narasi vs tabel data sektoral dan uji logika konsistensi statistik.',
            'badge' => 'Validasi Silang & Anomali',
        ],
        9 => [
            'id' => 9,
            'title' => 'Tahapan 9: Rekapitulasi Evaluasi & Matriks Tindak Lanjut',
            'filename' => 'tahapan_9_rekapitulasi_evaluasi_dan_matriks_tindak_lanjut.txt',
            'summary' => 'Penyusunan laporan baku BPS, klasifikasi temuan Kritis/Mayor/Minor, dan matriks rekomendasi perbaikan.',
            'badge' => 'Laporan & Rekapitulasi',
        ],
    ];

    /**
     * Tampilkan antarmuka PubCheck Studio.
     */
    public function index(Request $request, ?Document $document = null, ?int $version = null)
    {
        $documents = Document::with(['versions' => fn($q) => $q->orderBy('versi')])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($doc) {
                $latest = $doc->versions->last();
                return [
                    'id' => $doc->id,
                    'judul' => $doc->judul,
                    'doc_code' => $doc->doc_code,
                    'nama_file' => $latest?->nama_file ?? $doc->nama_file,
                    'versi' => $latest?->versi ?? 1,
                    'halaman' => (int) ($latest?->jumlah_halaman ?? $doc->jumlah_halaman ?? 0),
                    'ukuran' => $latest ? round($latest->file_size / (1024 * 1024), 2) . ' MB' : '0 MB',
                    'status' => $doc->status,
                ];
            });

        return Inertia::render('reviewer/PubCheckStudio', [
            'documents' => $documents,
            'initialDocumentId' => $document?->id ?? null,
            'initialVersion' => $version ?? null,
            'tahapanCatalog' => array_values($this->tahapanCatalog),
            'aiConfig' => [
                'provider' => 'deterministic',
                'model' => 'PubCheck 3.0 Engine',
                'tier' => 'PubCheck 3.0 Engine (Active)',
            ],
        ]);
    }

    /**
     * Jalankan pemeriksaan audit deterministik cepat berbasis audit_engine.py (pub-check3).
     */
    public function audit(Request $request)
    {
        $request->validate([
            'document_id' => 'nullable|integer',
            'version' => 'nullable|integer',
            'temp_path' => 'nullable|string',
        ]);

        $pdfPath = null;
        $pubName = null;
        $documentId = $request->input('document_id');

        if ($request->filled('temp_path')) {
            $tempRelative = $request->input('temp_path');
            $fullPath = storage_path('app/' . $tempRelative);
            if (file_exists($fullPath)) {
                $pdfPath = $fullPath;
                $pubName = pathinfo($fullPath, PATHINFO_FILENAME);
            }
        } elseif ($documentId) {
            $doc = Document::findOrFail($documentId);
            $vNum = $request->input('version');
            $vModel = $vNum
                ? $doc->versions()->where('versi', $vNum)->first()
                : $doc->versions()->orderBy('versi', 'desc')->first();

            if ($vModel && $vModel->path_file) {
                $pdfPath = Storage::disk('local')->path($vModel->path_file);
                $pubName = $doc->judul;
            }
        }

        if (!$pdfPath || !file_exists($pdfPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas PDF publikasi tidak ditemukan di sistem.',
            ], 404);
        }

        // Jalankan audit_engine.py secara deterministik & cepat
        $scriptPath = base_path('scripts/audit_engine.py');
        $pythonBin = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';

        $args = [$pythonBin, $scriptPath, $pdfPath, '--json'];
        if ($pubName) {
            $args[] = '--name';
            $args[] = $pubName;
        }

        $process = new Process($args);
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            return response()->json([
                'success' => false,
                'message' => 'Audit engine gagal: ' . $process->getErrorOutput(),
            ], 500);
        }

        $rawOutput = $process->getOutput();
        $data = json_decode($rawOutput, true);

        if (!$data || isset($data['error'])) {
            return response()->json([
                'success' => false,
                'message' => $data['error'] ?? 'Format keluaran audit engine tidak valid.',
            ], 500);
        }

        $data['success'] = true;
        $data['pdf_identifier'] = base64_encode($pdfPath);
        $data['document_id'] = $documentId;

        return response()->json($data);
    }

    /**
     * Render satu halaman PDF menjadi PNG (fitz PyMuPDF) untuk visual inspector.
     */
    public function renderPage(Request $request)
    {
        $page = max(1, (int) $request->input('page', 1));
        $dpi = max(72, min(300, (int) $request->input('dpi', 150)));

        $pdfPath = null;
        if ($request->filled('pdf_identifier')) {
            $decoded = base64_decode($request->input('pdf_identifier'), true);
            if ($decoded && file_exists($decoded)) {
                $pdfPath = $decoded;
            }
        } elseif ($request->filled('document_id')) {
            $doc = Document::find($request->input('document_id'));
            $vNum = $request->input('version');
            $vModel = $vNum
                ? $doc?->versions()->where('versi', $vNum)->first()
                : $doc?->versions()->orderBy('versi', 'desc')->first();

            if ($vModel && $vModel->path_file) {
                $p = Storage::disk('local')->path($vModel->path_file);
                if (file_exists($p)) {
                    $pdfPath = $p;
                }
            }
        }

        if (!$pdfPath || !file_exists($pdfPath)) {
            abort(404, 'Berkas PDF tidak ditemukan.');
        }

        $renderScript = base_path('scripts/render_page.py');
        $pythonBin = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';

        $process = new Process([$pythonBin, $renderScript, $pdfPath, (string) $page, (string) $dpi]);
        $process->setTimeout(15);
        $process->run();

        if (!$process->isSuccessful() || empty($process->getOutput())) {
            abort(500, 'Gagal merender halaman PDF.');
        }

        return response($process->getOutput())
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Dapatkan teks isi lengkap dari 9 berkas tahapan pemeriksaan resmi.
     */
    public function getTahapanDoc(Request $request, int $stage)
    {
        $stageInfo = $this->tahapanCatalog[$stage] ?? null;
        if (!$stageInfo) {
            return response()->json(['error' => 'Tahapan tidak ditemukan'], 404);
        }

        $filePath = storage_path('app/pubcheck_tahapan/' . $stageInfo['filename']);
        if (!file_exists($filePath)) {
            return response()->json(['error' => 'Berkas dokumentasi belum tersedia'], 404);
        }

        $content = file_get_contents($filePath);

        return response()->json([
            'stage' => $stage,
            'title' => $stageInfo['title'],
            'filename' => $stageInfo['filename'],
            'content' => $content,
        ]);
    }



    /**
     * Unggah berkas PDF baru untuk diuji cepat di PubCheck Studio.
     */
    public function uploadPdf(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:102400', // max 100MB
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $storedPath = $file->storeAs('temp_pubcheck', 'temp_' . uniqid() . '_' . $originalName, 'local');
        $fullPath = Storage::disk('local')->path($storedPath);

        // Hitung total halaman via PyMuPDF
        $pageCount = 0;
        $pythonBin = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
        $cmd = [$pythonBin, '-c', "import fitz, sys; doc = fitz.open(sys.argv[1]); print(len(doc))", $fullPath];
        $process = new Process($cmd);
        $process->run();
        if ($process->isSuccessful()) {
            $pageCount = (int) trim($process->getOutput());
        }

        return response()->json([
            'success' => true,
            'temp_path' => $storedPath,
            'filename' => $originalName,
            'file_size' => round($file->getSize() / (1024 * 1024), 2) . ' MB',
            'total_pages' => $pageCount,
            'pub_name' => pathinfo($originalName, PATHINFO_FILENAME),
        ]);
    }
}
