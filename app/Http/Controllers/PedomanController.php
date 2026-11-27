<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PedomanController extends Controller
{
    /**
     * Tampilkan pedoman pemeriksaan untuk Reviewer.
     */
    public function reviewer(): Response
    {
        return Inertia::render('reviewer/Pedoman', $this->getPedomanProps());
    }

    /**
     * Tampilkan pedoman publikasi untuk Pihak Pengaju (Applicant).
     */
    public function applicant(): Response
    {
        return Inertia::render('applicant/Pedoman', $this->getPedomanProps());
    }

    /**
     * Ambil seluruh data pedoman dinamis dari berkas katalog aturan resmi BPS 2023.
     */
    protected function getPedomanProps(): array
    {
        $catalogPath = storage_path('app/rules/pubcheck_rules_catalog.json');
        $catalog = [];
        if (file_exists($catalogPath)) {
            $catalog = json_decode(file_get_contents($catalogPath), true) ?: [];
        }

        $stages = $catalog['stages'] ?? [];
        $rules = $catalog['rules'] ?? [];

        // Format tahapan dan aturan untuk PedomanViewer
        $sectionsFormatted = collect($stages)->map(function ($stage) use ($rules) {
            $stageId = (int) ($stage['id'] ?? 0);
            $stageRules = collect($rules)->filter(fn($r) => (int) ($r['stage'] ?? 0) === $stageId)->values();

            $rulesFormatted = $stageRules->map(function ($r, $idx) {
                return [
                    'id' => $idx + 1,
                    'code' => $r['code'] ?? '',
                    'name' => $r['title'] ?? '',
                    'title' => $r['title'] ?? '',
                    'category' => $r['dimension'] ?? '',
                    'module_id' => 'mod-' . ($r['stage'] ?? 1),
                    'module_code' => 'TAHAP-' . ($r['stage'] ?? 1),
                    'module_title' => $r['title'] ?? '',
                    'req' => $r['description'] ?? '',
                    'ketentuan' => $r['description'] ?? '',
                    'tolerance' => $r['violation_criteria'] ?? null,
                    'detail' => $r['reference'] ?? '',
                    'evaluation_mode' => $r['inspection_type'] ?? 'Deterministik PyMuPDF',
                    'evaluation_type' => $r['severity'] ?? 'kritis',
                    'scope' => $r['dimension'] ?? 'Publikasi',
                    'active' => true,
                ];
            });

            // Baca berkas dokumentasi pedoman teknis jika tersedia di storage
            $filename = $stage['filename'] ?? null;
            $docContent = null;
            if ($filename) {
                $docPath = storage_path('app/pubcheck_tahapan/' . $filename);
                if (file_exists($docPath)) {
                    $docContent = file_get_contents($docPath);
                }
            }

            return [
                'id' => (string) $stageId,
                'section_id' => 'sec-' . $stageId,
                'code' => 'Tahap ' . $stageId,
                'title' => $stage['title'] ?? '',
                'raw_title' => $stage['short_title'] ?? $stage['title'] ?? '',
                'summary' => $stage['summary'] ?? '',
                'badge' => $stage['badge'] ?? null,
                'filename' => $filename,
                'doc_content' => $docContent,
                'modules_count' => 1,
                'rules_count' => $rulesFormatted->count(),
                'modules' => [
                    [
                        'id' => 'mod-' . $stageId,
                        'code' => 'TAHAP ' . $stageId,
                        'title' => $stage['short_title'] ?? $stage['title'],
                        'desc' => $stage['summary'] ?? '',
                        'rules_count' => $rulesFormatted->count(),
                        'rules' => $rulesFormatted,
                    ],
                ],
                'items' => $rulesFormatted,
            ];
        });

        $chapters = [
            [
                'id' => 'BAB-4',
                'number' => '4',
                'title' => 'Standardisasi Publikasi Buku BPS',
                'description' => 'Matriks evaluasi 9 tahapan dan 5 dimensi kepatuhan sesuai Pedoman Pembuatan Publikasi BPS Edisi 2023.',
                'sections' => $sectionsFormatted->values(),
            ],
        ];

        return [
            'pedoman' => [
                'sopTitle' => 'STANDARD OPERATING PROCEDURE',
                'title' => 'Buku Panduan Standar Publikasi & Inspeksi Visual',
                'description' => 'Dokumen ini mengatur ketentuan struktur, format visual, tata letak, dan tipografi publikasi buku statistik resmi BPS.',
                'effectiveDate' => 'Edisi 2023',
                'authority' => 'Quality Control Div. (BPS)',
                'status' => 'Active',
                'code' => 'PED-BPS-2023',
                'version' => 'v3.0',
                'total_rules' => count($rules),
                'chapters' => $chapters,
            ],
            'sections' => $sectionsFormatted,
            'total_rules' => count($rules),
        ];
    }
}

