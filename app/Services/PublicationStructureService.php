<?php

namespace App\Services;

class PublicationStructureService
{
    public const STRUCTURE_ANALYZER_VERSION = 'structure_v1';

    protected PdfProcessorService $pdfProcessor;

    public function __construct(PdfProcessorService $pdfProcessor)
    {
        $this->pdfProcessor = $pdfProcessor;
    }

    /**
     * Dapatkan path file structure.json untuk hash file tertentu.
     */
    public function getStructureJsonPath(string $fileHash, ?string $customCacheDir = null): string
    {
        $cacheDir = $customCacheDir ?: $this->pdfProcessor->getCacheDir($fileHash);
        return $cacheDir . DIRECTORY_SEPARATOR . 'structure.json';
    }

    /**
     * Simpan struktur publikasi ke structure.json di cache directory.
     */
    public function saveStructure(string $fileHash, array $structure, ?string $customCacheDir = null): string
    {
        $structureFile = $this->getStructureJsonPath($fileHash, $customCacheDir);
        file_put_contents($structureFile, json_encode($structure, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $structureFile;
    }

    /**
     * Ambil struktur publikasi dari cache disk jika tersedia.
     */
    public function getCachedStructure(string $fileHash, ?string $customCacheDir = null): ?array
    {
        $structureFile = $this->getStructureJsonPath($fileHash, $customCacheDir);
        if (file_exists($structureFile)) {
            $cached = json_decode(file_get_contents($structureFile), true);
            if (is_array($cached) && !empty($cached['pages'])) {
                return $cached;
            }
        }
        return null;
    }

    /**
     * Petakan struktur dan jenis setiap halaman dalam dokumen publikasi.
     * Memetakan seluruh halaman secara komprehensif (1..N) tanpa sampling.
     */
    public function mapStructure(string $pdfPath, ?string $fileHash = null, bool $force = false, ?string $customCacheDir = null): array
    {
        $hash = $fileHash ?: $this->pdfProcessor->getFileHash($pdfPath);

        if (!$force) {
            $cached = $this->getCachedStructure($hash, $customCacheDir);
            if ($cached !== null) {
                return $cached;
            }
        }

        $manifest = $this->pdfProcessor->extractAllPages($pdfPath, $customCacheDir);
        $pageCount = $manifest['page_count'];

        $structure = [
            'file_hash' => $hash,
            'page_count' => $pageCount,
            'cover_front' => 1,
            'cover_back' => $pageCount,
            'title_page' => null,
            'katalog_page' => null,
            'tim_penyusun_pages' => [],
            'kata_pengantar_pages' => [],
            'kata_sambutan_pages' => [],
            'daftar_isi_pages' => [],
            'daftar_tabel_pages' => [],
            'daftar_gambar_pages' => [],
            'daftar_lampiran_pages' => [],
            'penjelasan_teknis_pages' => [],
            'chapter_pages' => [], // [['bab' => 'BAB 1', 'page' => 25, 'title' => '...']]
            'daftar_pustaka_pages' => [],
            'indeks_pages' => [],
            'glosarium_pages' => [],
            'lampiran_pages' => [],
            'blank_pages' => [],
            'pages' => [], // page_num => ['page' => ..., 'type' => ..., 'title' => ..., 'objects' => [...], 'context' => ...]
            'stats' => [
                'pages_total' => $pageCount,
                'pages_processed' => 0,
                'pages_mapped' => 0,
                'pages_unmapped' => 0,
            ],
        ];

        $currentChapter = null;

        for ($i = 1; $i <= $pageCount; $i++) {
            $pageData = $this->pdfProcessor->getPage($pdfPath, $i, $hash, $customCacheDir);
            $text = $pageData['text'] ?? '';
            $trimmed = trim($text);
            $hasImages = $pageData['has_images'] ?? false;
            $textLen = strlen($trimmed);

            // Deteksi Objek Halaman
            $objects = [];
            if ($textLen > 0) {
                $objects[] = 'text';
            }
            if ($hasImages) {
                $objects[] = 'image';
            }

            $type = 'content_narrative';
            $title = '';

            // 1. Cek halaman kosong
            if (empty($trimmed)) {
                if ($i === 1) {
                    $type = 'cover_front';
                } elseif ($i === $pageCount) {
                    $type = 'cover_back';
                } else {
                    $type = 'blank_page';
                    $structure['blank_pages'][] = $i;
                }
            } else {
                $lines = array_values(array_filter(array_map('trim', explode("\n", $trimmed))));
                $firstFewLines = implode(' ', array_slice($lines, 0, 5));
                $upperFirstFew = strtoupper($firstFewLines);

                // 2. Klasifikasi Bagian Awal (Front Matter: halaman awal sebelum bab)
                if ($i <= 50) {
                    if ($i === 1) {
                        $type = 'cover_front';
                    } elseif (preg_match('/KATALOG\s+(?:DALAM\s+TERBITAN|KDT)|CATALOGUE/i', $text) || (str_contains($text, 'Katalog/') && str_contains($text, 'ISSN:'))) {
                        $type = 'katalog_kdt';
                        $structure['katalog_page'] = $i;
                    } elseif (preg_match('/\b(?:TIM\s+PENYUSUN|COMPILERS)\b/i', $firstFewLines)) {
                        $type = 'tim_penyusun';
                        $structure['tim_penyusun_pages'][] = $i;
                    } elseif (preg_match('/\b(?:KONTRIBUTOR\s+DATA|DATA\s+CONTRIBUTOR)\b/i', $firstFewLines)) {
                        $type = 'kontributor_data';
                    } elseif (preg_match('/\b(?:DAFTAR\s+ISI|TABLE\s+OF\s+CONTENTS|CONTENTS)\b/i', $firstFewLines)) {
                        $type = 'daftar_isi';
                        $structure['daftar_isi_pages'][] = $i;
                    } elseif (preg_match('/\b(?:DAFTAR\s+TABEL|LIST\s+OF\s+TABLES)\b/i', $firstFewLines)) {
                        $type = 'daftar_tabel';
                        $structure['daftar_tabel_pages'][] = $i;
                    } elseif (preg_match('/\b(?:DAFTAR\s+GAMBAR|DAFTAR\s+GRAFIK|LIST\s+OF\s+FIGURES)\b/i', $firstFewLines)) {
                        $type = 'daftar_gambar';
                        $structure['daftar_gambar_pages'][] = $i;
                    } elseif (preg_match('/\b(?:DAFTAR\s+LAMPIRAN|LIST\s+OF\s+APPENDICES)\b/i', $firstFewLines)) {
                        $type = 'daftar_lampiran';
                        $structure['daftar_lampiran_pages'][] = $i;
                    } elseif (preg_match('/\b(?:KATA\s+PENGANTAR|PREFACE)\b/i', $firstFewLines)) {
                        $type = 'kata_pengantar';
                        $structure['kata_pengantar_pages'][] = $i;
                    } elseif (preg_match('/\bKATA\s+SAMBUTAN\b/i', $firstFewLines)) {
                        $type = 'kata_sambutan';
                        $structure['kata_sambutan_pages'][] = $i;
                    } elseif (str_contains($upperFirstFew, 'PENJELASAN TEKNIS') || str_contains($upperFirstFew, 'PENJELASAN UMUM') || str_contains($upperFirstFew, 'EXPLANATORY NOTES')) {
                        $type = 'penjelasan_teknis';
                        $structure['penjelasan_teknis_pages'][] = $i;
                    }
                }

                // 3. Klasifikasi Bagian Penutup (Back Matter: 50 halaman terakhir)
                if ($i >= max(1, $pageCount - 50)) {
                    if ($i === $pageCount) {
                        $type = 'cover_back';
                    } elseif (preg_match('/\b(?:DAFTAR\s+PUSTAKA|BIBLIOGRAPHY|REFERENCES)\b/i', $firstFewLines)) {
                        $type = 'daftar_pustaka';
                        $structure['daftar_pustaka_pages'][] = $i;
                    } elseif (preg_match('/\b(?:INDEKS|INDEX)\b/i', $firstFewLines)) {
                        $type = 'indeks';
                        $structure['indeks_pages'][] = $i;
                    } elseif (preg_match('/\b(?:GLOSARIUM|GLOSSARY)\b/i', $firstFewLines)) {
                        $type = 'glosarium';
                        $structure['glosarium_pages'][] = $i;
                    } elseif (preg_match('/\bLAMPIRAN\s+[0-9A-Z]+\b/i', $firstFewLines) || preg_match('/\bKUESIONER\b/i', $firstFewLines)) {
                        $type = 'lampiran';
                        $structure['lampiran_pages'][] = $i;
                    }
                }

                // 4. Deteksi Awal Bab (Chapter Divider / Chapter Start)
                // Hanya deteksi di halaman batang tubuh (di luar halaman pendahuluan $i > 44)
                if ($i > 44 && $type === 'content_narrative' && preg_match('/^\s*(?:BAB\s+([IVX0-9]+)|([0-9]+)\.\s+([A-Z\s\/]+))\s*$/m', $text, $chMatch)) {
                    $chNum = !empty($chMatch[1]) ? $chMatch[1] : $chMatch[2];
                    $type = 'chapter_start';
                    $title = trim($chMatch[0]);
                    $currentChapter = $title;
                    $structure['chapter_pages'][] = [
                        'page' => $i,
                        'bab' => 'BAB ' . $chNum,
                        'title' => $title,
                    ];
                }

                // 5. Klasifikasi Halaman Isi Batang Tubuh (Tabel vs Gambar vs Narasi)
                if ($type === 'content_narrative') {
                    $hasTablePattern = preg_match('/(?:Tabel|Table)\s+[0-9]+\.[0-9]+/i', $text) || preg_match('/\bLanjutan\s+Tabel\b/i', $text);
                    $hasFigurePattern = preg_match('/(?:Gambar|Grafik|Figure)\s+[0-9]+\.[0-9]+/i', $text);

                    if ($hasTablePattern) {
                        $type = 'content_table';
                        if (!in_array('table', $objects)) {
                            $objects[] = 'table';
                        }
                    } elseif ($hasFigurePattern) {
                        $type = 'content_figure';
                    } else {
                        $type = 'content_narrative';
                    }
                }
            }

            $context = $currentChapter ?: ($i <= 50 ? 'Halaman Pendahuluan' : ($i >= $pageCount - 50 ? 'Halaman Penutup' : 'Batang Tubuh'));

            $structure['pages'][$i] = [
                'page' => $i,
                'type' => $type,
                'title' => $title,
                'objects' => $objects,
                'has_images' => $hasImages,
                'text_length' => $textLen,
                'context' => $context,
            ];
        }

        // Hitung statistik mapping halaman
        $structure['stats']['pages_processed'] = count($structure['pages']);
        $structure['stats']['pages_mapped'] = count(array_filter($structure['pages'], fn($p) => ($p['type'] ?? '') !== 'unknown'));
        $structure['stats']['pages_unmapped'] = count(array_filter($structure['pages'], fn($p) => ($p['type'] ?? '') === 'unknown'));

        $this->saveStructure($hash, $structure, $customCacheDir);

        return $structure;
    }
}
