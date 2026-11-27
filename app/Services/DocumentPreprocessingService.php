<?php

namespace App\Services;

use App\Exceptions\PreprocessingCancelledException;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DocumentPreprocessingService
{
    protected PdfProcessorService $pdfProcessor;
    protected PublicationStructureService $structureService;

    public function __construct(
        PdfProcessorService $pdfProcessor,
        PublicationStructureService $structureService
    ) {
        $this->pdfProcessor = $pdfProcessor;
        $this->structureService = $structureService;
    }

    /**
     * Dapatkan cache key deterministik berdasarkan kombinasi:
     * file_hash + PDF_PROCESSOR_VERSION + STRUCTURE_ANALYZER_VERSION.
     * Single Source of Truth untuk identitas cache preprocessing.
     */
    public function getCacheKey(
        string $fileHash,
        ?string $processorVersion = null,
        ?string $structureVersion = null
    ): string {
        $pVer = $processorVersion ?: PdfProcessorService::PDF_PROCESSOR_VERSION;
        $sVer = $structureVersion ?: PublicationStructureService::STRUCTURE_ANALYZER_VERSION;

        return "{$fileHash}/{$pVer}_{$sVer}";
    }

    /**
     * Dapatkan path direktori cache terversi.
     */
    public function getVersionedCacheDir(
        string $fileHash,
        ?string $processorVersion = null,
        ?string $structureVersion = null
    ): string {
        $key = $this->getCacheKey($fileHash, $processorVersion, $structureVersion);
        $dir = storage_path('app/pdf_cache/' . $key);

        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Alias backward-compatible untuk mendapatkan direktori cache.
     */
    public function getCacheDir(
        string $fileHash,
        ?string $processorVersion = null,
        ?string $structureVersion = null
    ): string {
        return $this->getVersionedCacheDir($fileHash, $processorVersion, $structureVersion);
    }

    /**
     * Validasi komprehensif apakah cache terversi lengkap, utuh, dan valid untuk digunakan ulang (Reusable).
     *
     * Cache VALID HANYA JIKA:
     * 1. file_hash cocok
     * 2. processor_version cocok
     * 3. structure_version cocok
     * 4. metadata.json tersedia & valid JSON (memiliki page_count)
     * 5. manifest.json tersedia & valid JSON (page_count > 0 dan pages tidak kosong)
     * 6. seluruh page_0001.json .. page_N.json (1..N) tersedia & valid JSON
     * 7. structure.json tersedia & valid JSON (memiliki pages)
     * 8. extracted_text.json tersedia & valid JSON (memiliki extracted_text dan file_hash cocok)
     */
    public function isCacheValid(
        string $fileHash,
        ?string $processorVersion = null,
        ?string $structureVersion = null,
        ?int $expectedPageCount = null
    ): bool {
        $pVer = $processorVersion ?: PdfProcessorService::PDF_PROCESSOR_VERSION;
        $sVer = $structureVersion ?: PublicationStructureService::STRUCTURE_ANALYZER_VERSION;

        $key = "{$fileHash}/{$pVer}_{$sVer}";
        $cacheDir = storage_path('app/pdf_cache/' . $key);

        if (!file_exists($cacheDir) || !is_dir($cacheDir)) {
            return false;
        }

        // 1. Cek metadata.json
        $metadataFile = $cacheDir . DIRECTORY_SEPARATOR . 'metadata.json';
        if (!file_exists($metadataFile)) {
            return false;
        }
        $metadata = json_decode(@file_get_contents($metadataFile), true);
        if (!is_array($metadata) || empty($metadata['page_count'])) {
            return false;
        }

        $metaPageCount = (int) $metadata['page_count'];
        if ($expectedPageCount !== null && $expectedPageCount > 0 && $expectedPageCount !== $metaPageCount) {
            return false;
        }

        // 2. Cek manifest.json
        $manifestFile = $cacheDir . DIRECTORY_SEPARATOR . 'manifest.json';
        if (!file_exists($manifestFile)) {
            return false;
        }
        $manifest = json_decode(@file_get_contents($manifestFile), true);
        if (!is_array($manifest) || ($manifest['page_count'] ?? 0) !== $metaPageCount || empty($manifest['pages'])) {
            return false;
        }

        // 3. Cek seluruh file page_XXXX.json dari 1 sampai page_count tanpa ada yang hilang
        for ($p = 1; $p <= $metaPageCount; $p++) {
            $pageFile = $cacheDir . DIRECTORY_SEPARATOR . sprintf('page_%04d.json', $p);
            if (!file_exists($pageFile)) {
                return false;
            }
            $pageData = json_decode(@file_get_contents($pageFile), true);
            if (!is_array($pageData) || !isset($pageData['page_number']) || (int)$pageData['page_number'] !== $p) {
                return false;
            }
        }

        // 4. Cek structure.json
        $structureFile = $cacheDir . DIRECTORY_SEPARATOR . 'structure.json';
        if (!file_exists($structureFile)) {
            return false;
        }
        $structure = json_decode(@file_get_contents($structureFile), true);
        if (!is_array($structure) || empty($structure['pages']) || count($structure['pages']) !== $metaPageCount) {
            return false;
        }

        // 5. Cek extracted_text.json
        $extractedTextFile = $cacheDir . DIRECTORY_SEPARATOR . 'extracted_text.json';
        if (!file_exists($extractedTextFile)) {
            return false;
        }
        $extractedText = json_decode(@file_get_contents($extractedTextFile), true);
        if (!is_array($extractedText) || empty($extractedText['extracted_text']) || ($extractedText['file_hash'] ?? '') !== $fileHash) {
            return false;
        }

        return true;
    }

    /**
     * Muat seluruh artefak preprocessing untuk DocumentVersion yang sudah READY.
     * Digunakan oleh AiInspectionService untuk mendapatkan data siap pakai tanpa proses ulang PDF.
     *
     * @param DocumentVersion $version
     * @return array Artefak preprocessing lengkap
     * @throws \RuntimeException Jika preprocessing belum ready atau cache tidak lengkap
     */
    public function loadPreprocessedArtifacts(DocumentVersion $version): array
    {
        if (!$version->canInspect()) {
            throw new \RuntimeException(
                "Dokumen belum selesai dipreproses (status: '{$version->preprocessing_status}'). "
                . "Preprocessing harus berstatus 'ready' sebelum pemeriksaan dapat dimulai."
            );
        }

        $pdfPath = Storage::disk('local')->path($version->path_file);
        if (!file_exists($pdfPath)) {
            throw new \RuntimeException("File PDF tidak ditemukan di storage: {$version->path_file} (path: {$pdfPath})");
        }

        $fileHash = $version->file_hash ?: $this->pdfProcessor->getFileHash($pdfPath);
        $pVer = $version->processor_version ?: PdfProcessorService::PDF_PROCESSOR_VERSION;
        $sVer = $version->structure_version ?: PublicationStructureService::STRUCTURE_ANALYZER_VERSION;

        if (!$this->isCacheValid($fileHash, $pVer, $sVer, $version->jumlah_halaman)) {
            throw new \RuntimeException(
                "Artefak preprocessing untuk DocumentVersion #{$version->id} tidak valid atau tidak lengkap di disk cache ({$fileHash}/{$pVer}_{$sVer}). "
                . "Jalankan ulang preprocessing sebelum memulai pemeriksaan."
            );
        }

        $versionedCacheDir = $this->getVersionedCacheDir($fileHash, $pVer, $sVer);
        $metadata = $this->getCachedMetadata($fileHash, $pVer, $sVer);
        $manifest = $this->getCachedManifest($fileHash, $pVer, $sVer);
        $structure = $this->getCachedStructure($fileHash, $pVer, $sVer);
        $extractedTextData = $this->getCachedExtractedText($fileHash, $pVer, $sVer);

        $pageCount = (int) ($metadata['page_count'] ?? $manifest['page_count'] ?? $version->jumlah_halaman ?? 0);

        return [
            'file_hash' => $fileHash,
            'page_count' => $pageCount,
            'metadata' => $metadata,
            'manifest' => $manifest,
            'structure' => $structure,
            'extracted_text' => $extractedTextData['extracted_text'] ?? '',
            'front_pages_text' => $extractedTextData['front_pages_text'] ?? '',
            'back_pages_text' => $extractedTextData['back_pages_text'] ?? '',
            'body_pages_text' => $extractedTextData['body_pages_text'] ?? '',
            'extracted_text_data' => $extractedTextData,
            'cache_dir' => $versionedCacheDir,
            'processor_version' => $pVer,
            'structure_version' => $sVer,
            'pdf_path' => $pdfPath,
        ];
    }

    /**
     * Jalankan pipeline preprocessing dokumen secara menyeluruh.
     * Jika cache versi yang sama terverifikasi valid (Cache Hit), langsung memuat artefak tanpa ekstraksi ulang.
     *
     * @param DocumentVersion $version
     * @param callable|null $progressCallback Callback signature: fn(string $stage, int $progress)
     * @return array Ringkasan hasil artefak preprocessing
     * @throws PreprocessingCancelledException|Throwable
     */
    public function preprocess(DocumentVersion $version, ?callable $progressCallback = null): array
    {
        // Checkpoint 1: Sebelum preprocessing dimulai
        $this->checkCancellation($version);

        $this->reportProgress($version, 'Memvalidasi dokumen', 5, $progressCallback);

        // 1. Validasi file PDF di storage
        $pdfPath = Storage::disk('local')->path($version->path_file);
        if (!file_exists($pdfPath)) {
            throw new \RuntimeException("File PDF tidak ditemukan di storage: {$version->path_file} (path: {$pdfPath})");
        }

        // 2. Hitung dan verifikasi SHA-256 hash
        $fileHash = $this->pdfProcessor->getFileHash($pdfPath);
        if ($version->file_hash !== $fileHash) {
            $version->update(['file_hash' => $fileHash]);
        }

        $pVer = PdfProcessorService::PDF_PROCESSOR_VERSION;
        $sVer = PublicationStructureService::STRUCTURE_ANALYZER_VERSION;
        $versionedCacheDir = $this->getVersionedCacheDir($fileHash, $pVer, $sVer);

        // 3. Cache Reuse Check: Jika seluruh 5 artefak versi ini sudah lengkap dan valid di disk
        if ($this->isCacheValid($fileHash, $pVer, $sVer, $version->jumlah_halaman)) {
            $this->checkCancellation($version);
            $this->reportProgress($version, 'Memuat artefak dari cache terverifikasi', 90, $progressCallback);

            $metadata = $this->getCachedMetadata($fileHash, $pVer, $sVer);
            $manifest = $this->getCachedManifest($fileHash, $pVer, $sVer);
            $structure = $this->getCachedStructure($fileHash, $pVer, $sVer);
            $extractedText = $this->getCachedExtractedText($fileHash, $pVer, $sVer);
            $pageCount = (int) ($metadata['page_count'] ?? $manifest['page_count'] ?? $version->jumlah_halaman);

            if ($pageCount > 0 && (int) $version->jumlah_halaman !== $pageCount) {
                $version->update(['jumlah_halaman' => $pageCount]);
            }

            $version->update([
                'preprocessing_status' => DocumentVersion::PREPROCESS_READY,
                'preprocessing_progress' => 100,
                'preprocessing_stage' => 'Selesai',
                'preprocessing_completed_at' => now(),
                'preprocessing_error' => null,
                'processor_version' => $pVer,
                'structure_version' => $sVer,
            ]);

            if ($progressCallback !== null) {
                $progressCallback('Selesai', 100);
            }

            return [
                'file_hash' => $fileHash,
                'page_count' => $pageCount,
                'metadata' => $metadata,
                'manifest' => $manifest,
                'structure' => $structure,
                'extracted_text' => $extractedText,
                'processor_version' => $pVer,
                'structure_version' => $sVer,
                'from_cache' => true,
            ];
        }

        $this->reportProgress($version, 'Memvalidasi dokumen', 10, $progressCallback);

        // Checkpoint 2: Sebelum metadata
        $this->checkCancellation($version);
        $this->reportProgress($version, 'Membaca metadata PDF', 15, $progressCallback);

        // 4. Ekstrak metadata PDF ke versioned cache dir
        $metadata = $this->pdfProcessor->getMetadata($pdfPath, $versionedCacheDir);
        $pageCount = (int) ($metadata['page_count'] ?? 0);
        if ($pageCount > 0 && (int) $version->jumlah_halaman !== $pageCount) {
            $version->update(['jumlah_halaman' => $pageCount]);
        }

        $this->reportProgress($version, 'Membaca metadata PDF', 20, $progressCallback);

        // Checkpoint 3: Sebelum ekstraksi halaman
        $this->checkCancellation($version);
        $this->reportProgress($version, 'Mengekstrak halaman dokumen', 30, $progressCallback);

        // 5. Ekstrak semua halaman ke versioned cache dir
        $manifest = $this->pdfProcessor->extractAllPages($pdfPath, $versionedCacheDir);
        $pageCount = (int) ($manifest['page_count'] ?? $pageCount);

        $this->reportProgress($version, 'Ekstraksi halaman selesai', 70, $progressCallback);

        // Checkpoint 4: Sebelum analisis struktur
        $this->checkCancellation($version);
        $this->reportProgress($version, 'Menganalisis struktur dokumen', 75, $progressCallback);

        // 6. Analisis struktur dokumen ke versioned cache dir
        $structure = $this->structureService->mapStructure($pdfPath, $fileHash, true, $versionedCacheDir);

        $this->reportProgress($version, 'Struktur dokumen selesai dianalisis', 85, $progressCallback);

        // Checkpoint 5: Sebelum penyusunan teks
        $this->checkCancellation($version);
        $this->reportProgress($version, 'Menyusun teks dokumen', 88, $progressCallback);

        // 7. Susun dan simpan extracted_text.json di versioned cache dir
        $extractedTextData = $this->compileAndSaveExtractedText(
            $pdfPath,
            $version->nama_file,
            $pageCount,
            $structure,
            $fileHash,
            $versionedCacheDir
        );

        $this->reportProgress($version, 'Menyelesaikan preprocessing', 95, $progressCallback);

        // Checkpoint 6: Sebelum status READY
        $this->checkCancellation($version);

        // 8. Tandai DocumentVersion sebagai READY
        $version->update([
            'preprocessing_status' => DocumentVersion::PREPROCESS_READY,
            'preprocessing_progress' => 100,
            'preprocessing_stage' => 'Selesai',
            'preprocessing_completed_at' => now(),
            'preprocessing_error' => null,
            'processor_version' => $pVer,
            'structure_version' => $sVer,
        ]);

        if ($progressCallback !== null) {
            $progressCallback('Selesai', 100);
        }

        return [
            'file_hash' => $fileHash,
            'page_count' => $pageCount,
            'metadata' => $metadata,
            'manifest' => $manifest,
            'structure' => $structure,
            'extracted_text' => $extractedTextData,
            'processor_version' => $pVer,
            'structure_version' => $sVer,
            'from_cache' => false,
        ];
    }

    /**
     * Kompilasi teks dokumen (front matter, back matter, body pages)
     * dan simpan sebagai extracted_text.json di direktori cache yang ditentukan.
     */
    public function compileAndSaveExtractedText(
        string $pdfPath,
        string $filename,
        int $pageCount,
        array $structure,
        string $fileHash,
        ?string $customCacheDir = null
    ): array {
        $cacheDir = $customCacheDir ?: $this->getVersionedCacheDir($fileHash);

        $frontPagesText = '';
        $bodyStartPage = !empty($structure['chapter_pages']) ? (int) $structure['chapter_pages'][0]['page'] : 45;
        for ($p = 1; $p < min($bodyStartPage, $pageCount); $p++) {
            $pData = $this->pdfProcessor->getPage($pdfPath, $p, $fileHash, $cacheDir);
            if (!empty($pData['text'])) {
                $frontPagesText .= "\n[HALAMAN {$p}]\n" . $pData['text'];
            }
        }

        $backPagesText = '';
        $backStartPage = max(1, $pageCount - 25);
        for ($p = $backStartPage; $p <= $pageCount; $p++) {
            $pData = $this->pdfProcessor->getPage($pdfPath, $p, $fileHash, $cacheDir);
            if (!empty($pData['text'])) {
                $backPagesText .= "\n[HALAMAN {$p}]\n" . $pData['text'];
            }
        }

        $bodyPagesText = '';
        for ($p = $bodyStartPage; $p < $backStartPage; $p++) {
            $pData = $this->pdfProcessor->getPage($pdfPath, $p, $fileHash, $cacheDir);
            if (!empty($pData['text'])) {
                $bodyPagesText .= "\n[HALAMAN {$p}]\n" . $pData['text'];
            }
        }

        $fullExtractedText = "=== DOKUMEN PUBLIKASI BPS ===\n"
            . "Nama File: " . $filename . "\n"
            . "Jumlah Halaman: " . $pageCount . "\n\n"
            . "=== BAGIAN AWAL & KOVER DEPAN ===" . $frontPagesText . "\n\n"
            . "=== BAGIAN AKHIR & KOVER BELAKANG ===" . $backPagesText . "\n\n"
            . "=== ISI BATANG TUBUH ===\n" . $bodyPagesText;

        $data = [
            'file_hash' => $fileHash,
            'nama_file' => $filename,
            'page_count' => $pageCount,
            'front_pages_text' => $frontPagesText,
            'back_pages_text' => $backPagesText,
            'body_pages_text' => $bodyPagesText,
            'extracted_text' => $fullExtractedText,
            'compiled_at' => now()->toIso8601String(),
        ];

        $extractedTextFile = $cacheDir . DIRECTORY_SEPARATOR . 'extracted_text.json';
        file_put_contents($extractedTextFile, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $data;
    }

    /**
     * Ambil metadata dari cache disk jika tersedia.
     */
    public function getCachedMetadata(string $fileHash, ?string $processorVersion = null, ?string $structureVersion = null): ?array
    {
        $file = $this->getVersionedCacheDir($fileHash, $processorVersion, $structureVersion) . DIRECTORY_SEPARATOR . 'metadata.json';
        if (file_exists($file)) {
            $data = json_decode(@file_get_contents($file), true);
            if (is_array($data) && !empty($data['page_count'])) {
                return $data;
            }
        }
        return null;
    }

    /**
     * Ambil manifest dari cache disk jika tersedia.
     */
    public function getCachedManifest(string $fileHash, ?string $processorVersion = null, ?string $structureVersion = null): ?array
    {
        $file = $this->getVersionedCacheDir($fileHash, $processorVersion, $structureVersion) . DIRECTORY_SEPARATOR . 'manifest.json';
        if (file_exists($file)) {
            $data = json_decode(@file_get_contents($file), true);
            if (is_array($data) && !empty($data['page_count'])) {
                return $data;
            }
        }
        return null;
    }

    /**
     * Ambil structure dari cache disk jika tersedia.
     */
    public function getCachedStructure(string $fileHash, ?string $processorVersion = null, ?string $structureVersion = null): ?array
    {
        $dir = $this->getVersionedCacheDir($fileHash, $processorVersion, $structureVersion);
        return $this->structureService->getCachedStructure($fileHash, $dir);
    }

    /**
     * Ambil extracted_text dari cache disk jika tersedia.
     */
    public function getCachedExtractedText(string $fileHash, ?string $processorVersion = null, ?string $structureVersion = null): ?array
    {
        $file = $this->getVersionedCacheDir($fileHash, $processorVersion, $structureVersion) . DIRECTORY_SEPARATOR . 'extracted_text.json';
        if (file_exists($file)) {
            $data = json_decode(@file_get_contents($file), true);
            if (is_array($data) && !empty($data['extracted_text'])) {
                return $data;
            }
        }
        return null;
    }

    /**
     * Backward-compatible helper: periksa apakah seluruh 5 artefak wajib lengkap di cache.
     */
    public function hasAllArtifacts(string $fileHash, int $pageCount, ?string $processorVersion = null, ?string $structureVersion = null): bool
    {
        return $this->isCacheValid($fileHash, $processorVersion, $structureVersion, $pageCount);
    }

    /**
     * Periksa apakah pembatalan diminta oleh pengguna.
     *
     * @throws PreprocessingCancelledException
     */
    public function checkCancellation(DocumentVersion $version): void
    {
        $fresh = DocumentVersion::where('id', $version->id)
            ->select(['id', 'cancel_requested', 'preprocessing_status'])
            ->first();

        if ($fresh && ($fresh->cancel_requested || $fresh->preprocessing_status === DocumentVersion::PREPROCESS_CANCELLED)) {
            throw new PreprocessingCancelledException('Preprocessing dibatalkan oleh pengguna.');
        }
    }

    /**
     * Update progress dan stage pada DocumentVersion serta panggil callback jika ada.
     */
    protected function reportProgress(
        DocumentVersion $version,
        string $stage,
        int $progress,
        ?callable $progressCallback = null
    ): void {
        $progress = max(0, min(100, $progress));

        $version->update([
            'preprocessing_status' => DocumentVersion::PREPROCESS_PROCESSING,
            'preprocessing_stage' => $stage,
            'preprocessing_progress' => $progress,
        ]);

        if ($progressCallback !== null) {
            $progressCallback($stage, $progress);
        }
    }
}
