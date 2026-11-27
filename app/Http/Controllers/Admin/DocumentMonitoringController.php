<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DocumentMonitoringController extends Controller
{
    /**
     * Tampilkan halaman monitoring pemeriksaan dokumen untuk Admin.
     */
    public function index(Request $request): Response
    {
        $reviewerUser = User::where('role', 'reviewer')->first();
        $reviewerName = $reviewerUser ? $reviewerUser->name : 'Petugas Pemeriksa';

        $documents = Document::with(['versions.inspectionResults', 'versions.reviewer', 'versions.inspectionRuns.user', 'uploader'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $formattedDocuments = $documents->map(function ($doc) use ($reviewerName) {
            $latestVersion = $doc->versions->sortByDesc('versi')->first();
            $actualReviewer = $latestVersion?->reviewer_name ?? $latestVersion?->reviewer?->name ?? $reviewerName;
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

            $totalCompliant = 0;
            $totalNonCompliant = 0;
            $totalVerification = 0;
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

                $totalItems = array_sum(array_column($stageStats, 'total'));
                $totalCompliant = array_sum(array_column($stageStats, 'compliant'));
                $totalNonCompliant = $totalKritis + $totalMayor;
                $totalVerification = $totalMinor;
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
                        $stageStats[$targetStage]['nonCompliant']++;
                        $stageStats[$targetStage]['mayor']++;
                        $totalNonCompliant++;
                        $totalMayor++;
                    } elseif ($statuses->contains('Verifikasi')) {
                        $stageStats[$targetStage]['verification']++;
                        $stageStats[$targetStage]['minor']++;
                        $totalVerification++;
                        $totalMinor++;
                    } elseif ($statuses->contains('Sesuai')) {
                        $stageStats[$targetStage]['compliant']++;
                        $totalCompliant++;
                    }
                }

                foreach ($stageStats as $key => &$data) {
                    $data['total'] = $data['compliant'] + $data['nonCompliant'] + $data['verification'];
                    $data['sesuai'] = $data['compliant'];
                    $data['tidak_sesuai'] = $data['nonCompliant'];
                    $data['verifikasi'] = $data['verification'];
                    if ($data['kritis'] > 0 || $data['mayor'] > 0) {
                        $data['status'] = 'Perlu Perbaikan';
                    } elseif ($data['minor'] > 0) {
                        $data['status'] = 'Catatan Minor';
                    } else {
                        $data['status'] = 'Selesai';
                    }
                }
                unset($data);

                $totalItems = $totalCompliant + $totalNonCompliant + $totalVerification;
            } else {
                $totalItems = 0;
            }

            $history = [];
            $uploaderName = $doc->uploader->name ?? 'Pengaju';

            $history[] = [
                'time' => $doc->created_at->format('d M Y H:i'),
                'user' => $uploaderName,
                'action' => 'Mengajukan dokumen publikasi v1',
            ];

            foreach ($doc->versions->sortBy('versi') as $ver) {
                if ($ver->versi > 1) {
                    $history[] = [
                        'time' => $ver->created_at->format('d M Y H:i'),
                        'user' => $uploaderName,
                        'action' => 'Mengunggah pembaruan berkas versi v' . $ver->versi . ($ver->keterangan ? ' (' . $ver->keterangan . ')' : ''),
                    ];
                }
            }

            if ($results->isNotEmpty() && $latestVersion) {
                $history[] = [
                    'time' => $latestVersion->created_at->addMinutes(1)->format('d M Y H:i'),
                    'user' => 'System AI Engine',
                    'action' => 'Selesai mengevaluasi aturan pedoman (' . $totalItems . ' item dinilai)',
                ];
            }

            if ($doc->status === Document::STATUS_DIPERIKSA) {
                $history[] = [
                    'time' => $doc->updated_at->format('d M Y H:i'),
                    'user' => $reviewerName,
                    'action' => 'Membuka workspace pemeriksaan dan sedang melakukan telaah',
                ];
            } elseif ($doc->status === Document::STATUS_PERBAIKAN) {
                $catatan = $latestVersion?->catatan_reviewer ? ' ("' . Str::limit($latestVersion->catatan_reviewer, 50) . '")' : '';
                $history[] = [
                    'time' => $doc->updated_at->format('d M Y H:i'),
                    'user' => $reviewerName,
                    'action' => 'Menyelesaikan telaah: status ditetapkan Perlu Perbaikan' . $catatan,
                ];
            } elseif ($doc->status === Document::STATUS_SELESAI) {
                $history[] = [
                    'time' => $doc->updated_at->format('d M Y H:i'),
                    'user' => $reviewerName,
                    'action' => 'Menyetujui publikasi: dokumen dinyatakan Sesuai Standar',
                ];
            }

            $currentVersionNum = $latestVersion ? $latestVersion->versi : $doc->versi;

            return [
                'id' => $doc->id,
                'insCode' => 'INS-' . str_pad($latestVersion ? $latestVersion->id : $doc->id, 3, '0', STR_PAD_LEFT),
                'docCode' => $doc->doc_code,
                'judul' => $doc->judul,
                'pengaju' => $uploaderName,
                'instansi' => 'BPS',
                'reviewer' => $actualReviewer,
                'tanggal_diterima' => ($latestVersion?->created_at ?? $doc->created_at)->format('d M Y H:i'),
                'jumlah_halaman' => $latestVersion?->jumlah_halaman ?? $doc->jumlah_halaman ?? 0,
                'status' => $doc->status_label,
                'jumlah_temuan' => $totalNonCompliant,
                'ukuran_file' => $latestVersion?->formatted_file_size ?? $doc->formatted_file_size ?? '0 MB',
                'versi' => 'v' . $currentVersionNum,
                'totalItems' => $totalItems,
                'compliantItems' => $totalCompliant,
                'nonCompliantItems' => $totalNonCompliant,
                'verificationNeeded' => $totalVerification,
                'kritis' => $totalKritis,
                'mayor' => $totalMayor,
                'minor' => $totalMinor,
                'stageBreakdown' => array_values($stageStats),
                'babBreakdown' => array_values($stageStats),
                'history' => $history,
                'download_url' => route('admin.dokumen.versi.download', [$doc->id, $currentVersionNum]),
            ];
        });

        return Inertia::render('admin/Dokumen', [
            'daftarDokumen' => $formattedDocuments->values()->toArray(),
        ]);
    }

    /**
     * Unduh berkas versi dokumen (Admin monitoring access).
     */
    public function downloadVersion(Request $request, Document $document, int $version)
    {
        $versionModel = $document->versions()->where('versi', $version)->firstOrFail();
        $path = $versionModel->path_file;

        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->download($path, $versionModel->nama_file);
    }
}
