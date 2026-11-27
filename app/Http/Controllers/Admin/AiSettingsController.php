<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    /**
     * Tampilkan halaman Aturan Evaluasi (PubCheck Rules BPS 2023).
     */
    public function pubcheckRules(Request $request): Response
    {
        $catalogPath = storage_path('app/rules/pubcheck_rules_catalog.json');
        $catalog = [
            'stages' => [],
            'dimensions' => [],
            'rules' => [],
            'total_stages' => 9,
            'pedoman_reference' => 'Pedoman Pembuatan Publikasi BPS Edisi 2023',
            'system' => 'BPS PubCheck 3.0 Audit Engine',
        ];

        if (file_exists($catalogPath)) {
            $catalog = json_decode(file_get_contents($catalogPath), true) ?: $catalog;
        }

        // Baca sampel isi tahapan 1 untuk inisialisasi cepat
        $initialStageDoc = '';
        $stage1Path = storage_path('app/pubcheck_tahapan/tahapan_1_kerangka_acuan_dan_pedoman.txt');
        if (file_exists($stage1Path)) {
            $initialStageDoc = file_get_contents($stage1Path);
        }

        return Inertia::render('admin/PubCheckRules', [
            'catalog' => $catalog,
            'stages' => $catalog['stages'] ?? [],
            'dimensions' => $catalog['dimensions'] ?? [],
            'rules' => $catalog['rules'] ?? [],
            'initialStageDoc' => $initialStageDoc,
        ]);
    }

    /**
     * Dapatkan teks isi lengkap dari 9 berkas tahapan acuan resmi BPS.
     */
    public function getPubcheckTahapanText(int $stage): JsonResponse
    {
        $catalogPath = storage_path('app/rules/pubcheck_rules_catalog.json');
        $filename = null;
        if (file_exists($catalogPath)) {
            $catalog = json_decode(file_get_contents($catalogPath), true);
            foreach ($catalog['stages'] ?? [] as $st) {
                if ((int) ($st['id'] ?? 0) === $stage) {
                    $filename = $st['filename'] ?? null;
                    break;
                }
            }
        }

        if (!$filename) {
            $map = [
                1 => 'tahapan_1_kerangka_acuan_dan_pedoman.txt',
                2 => 'tahapan_2_inventarisasi_struktur_dan_halaman_publikasi.txt',
                3 => 'tahapan_3_pemeriksaan_kover_katalog_tim_kontributor.txt',
                4 => 'tahapan_4_pemeriksaan_kata_pengantar_dan_daftar_awal.txt',
                5 => 'tahapan_5_pemeriksaan_daftar_tabel_daftar_gambar_dan_infografis.txt',
                6 => 'tahapan_6_pemeriksaan_bab1_sd_bab4.txt',
                7 => 'tahapan_7_pemeriksaan_bab5_sd_bab8_dan_daftar_pustaka.txt',
                8 => 'tahapan_8_analisis_validasi_silang_dan_anomali_data.txt',
                9 => 'tahapan_9_rekapitulasi_evaluasi_dan_matriks_tindak_lanjut.txt',
            ];
            $filename = $map[$stage] ?? null;
        }

        $filePath = storage_path('app/pubcheck_tahapan/' . $filename);
        if (!$filename || !file_exists($filePath)) {
            return response()->json(['error' => 'Dokumentasi tahapan tidak ditemukan'], 404);
        }

        return response()->json([
            'stage' => $stage,
            'filename' => $filename,
            'content' => file_get_contents($filePath),
        ]);
    }
}
