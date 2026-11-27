<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

class PdfProcessorService
{
    public const PDF_PROCESSOR_VERSION = 'pdf_processor_v1';

    protected string $scriptPath;
    protected string $pythonBin;
    protected string $cacheBasePath;
    protected array $fileHashes = [];

    public function __construct()
    {
        $this->scriptPath = base_path('scripts/pdf_extract.py');

        // Deteksi Python binary yang valid (Linux vs Windows / Laragon)
        $envPython = env('PYTHON_BINARY') ?: env('PYTHON_BIN');
        $laragonPython = 'C:\\laragon\\bin\\python\\python-3.10\\python.exe';

        if ($envPython && (file_exists($envPython) || !str_contains($envPython, DIRECTORY_SEPARATOR))) {
            $this->pythonBin = $envPython;
        } elseif (PHP_OS_FAMILY === 'Windows' && file_exists($laragonPython)) {
            $this->pythonBin = $laragonPython;
        } elseif (PHP_OS_FAMILY !== 'Windows') {
            if (file_exists('/usr/bin/python3')) {
                $this->pythonBin = '/usr/bin/python3';
            } elseif (file_exists('/usr/local/bin/python3')) {
                $this->pythonBin = '/usr/local/bin/python3';
            } elseif (file_exists('/usr/bin/python')) {
                $this->pythonBin = '/usr/bin/python';
            } else {
                $this->pythonBin = 'python3';
            }
        } else {
            $this->pythonBin = 'python';
        }

        $this->cacheBasePath = storage_path('app/pdf_cache');

        if (!file_exists($this->cacheBasePath)) {
            @mkdir($this->cacheBasePath, 0755, true);
        }
    }

    /**
     * Jalankan script Python dengan environment variabel OS yang lengkap dan aman.
     */
    protected function runPython(array $args, int $timeout = 60): \Illuminate\Contracts\Process\ProcessResult
    {
        $cmd = array_merge([$this->pythonBin, $this->scriptPath], $args);

        $env = [
            'PYTHONHASHSEED' => '0',
            'PYTHONIOENCODING' => 'utf-8',
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $systemRoot = getenv('SystemRoot') ?: getenv('SYSTEMROOT') ?: 'C:\\Windows';
            $windir = getenv('WINDIR') ?: 'C:\\Windows';
            $path = getenv('PATH') ?: '';
            if (file_exists($this->pythonBin)) {
                $pyDir = dirname($this->pythonBin);
                $path = $pyDir . ';' . $pyDir . '\\Scripts;' . $path;
            }
            $env['SYSTEMROOT'] = $systemRoot;
            $env['SystemRoot'] = $systemRoot;
            $env['WINDIR'] = $windir;
            $env['TEMP'] = sys_get_temp_dir();
            $env['TMP'] = sys_get_temp_dir();
            $env['PATH'] = $path;
        } else {
            // Linux / Unix environment
            $path = getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin';
            $env['PATH'] = $path;
            $env['TMPDIR'] = sys_get_temp_dir();
        }

        return Process::timeout($timeout)
            ->env($env)
            ->run($cmd);
    }

    /**
     * Ekstrak pesan kesalahan dari proses Python baik dari stderr maupun stdout.
     */
    protected function getProcessErrorMessage(\Illuminate\Contracts\Process\ProcessResult $result): string
    {
        $err = trim($result->errorOutput());
        $out = trim($result->output());

        if (!empty($err)) {
            return $err;
        }

        if (!empty($out)) {
            $json = json_decode($out, true);
            if (is_array($json) && isset($json['error'])) {
                return $json['error'];
            }
            return $out;
        }

        return 'Proses Python gagal dengan kode keluar ' . $result->exitCode();
    }

    /**
     * Hitung SHA-256 hash dari file PDF (dengan in-memory memoization).
     */
    public function getFileHash(string $pdfPath): string
    {
        if (!isset($this->fileHashes[$pdfPath])) {
            $this->fileHashes[$pdfPath] = hash_file('sha256', $pdfPath);
        }
        return $this->fileHashes[$pdfPath];
    }

    /**
     * Dapatkan path direktori cache untuk hash tertentu (mendukung versioned sub-directory).
     */
    public function getCacheDir(
        string $fileHash,
        ?string $processorVersion = null,
        ?string $structureVersion = null
    ): string {
        $dir = $this->cacheBasePath . DIRECTORY_SEPARATOR . $fileHash;
        if ($processorVersion !== null || $structureVersion !== null) {
            $pVer = $processorVersion ?: self::PDF_PROCESSOR_VERSION;
            $sVer = $structureVersion ?: PublicationStructureService::STRUCTURE_ANALYZER_VERSION;
            $dir .= DIRECTORY_SEPARATOR . "{$pVer}_{$sVer}";
        }
        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Ambil metadata lengkap dokumen PDF.
     */
    public function getMetadata(string $pdfPath, ?string $customCacheDir = null): array
    {
        $fileHash = $this->getFileHash($pdfPath);
        $cacheDir = $customCacheDir ?: $this->getCacheDir($fileHash);
        $metadataFile = $cacheDir . DIRECTORY_SEPARATOR . 'metadata.json';

        if (file_exists($metadataFile)) {
            $cached = json_decode(file_get_contents($metadataFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $result = $this->runPython(['metadata', $pdfPath], 60);

        if (!$result->successful()) {
            $errMsg = $this->getProcessErrorMessage($result);
            Log::error('Gagal mengambil metadata PDF: ' . $errMsg);
            throw new \RuntimeException('Gagal memproses metadata PDF: ' . $errMsg);
        }

        $data = json_decode(trim($result->output()), true);
        if (!$data || isset($data['error'])) {
            throw new \RuntimeException('Output metadata tidak valid: ' . ($data['error'] ?? 'Unknown error'));
        }

        file_put_contents($metadataFile, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $data;
    }

    /**
     * Ekstrak teks dan struktur semua halaman PDF ke disk cache.
     * Mengembalikan manifest berisi ringkasan setiap halaman.
     */
    public function extractAllPages(string $pdfPath, ?string $customCacheDir = null): array
    {
        $fileHash = $this->getFileHash($pdfPath);
        $cacheDir = $customCacheDir ?: $this->getCacheDir($fileHash);
        $manifestFile = $cacheDir . DIRECTORY_SEPARATOR . 'manifest.json';

        if (file_exists($manifestFile)) {
            $manifest = json_decode(file_get_contents($manifestFile), true);
            if (is_array($manifest) && ($manifest['page_count'] ?? 0) > 0) {
                return $manifest;
            }
        }

        $result = $this->runPython(['all_pages', $pdfPath, $cacheDir], 300);

        if (!$result->successful()) {
            $errMsg = $this->getProcessErrorMessage($result);
            Log::error('Ekstraksi all_pages gagal: ' . $errMsg);
            throw new \RuntimeException('Gagal mengekstrak halaman PDF: ' . $errMsg);
        }

        $data = json_decode(trim($result->output()), true);
        if (!$data || isset($data['error'])) {
            throw new \RuntimeException('Manifest ekstraksi tidak valid: ' . ($data['error'] ?? 'Unknown error'));
        }

        return $data;
    }

    /**
     * Ambil data lengkap satu halaman (teks, blok teks, koordinat bbox).
     */
    public function getPage(string $pdfPath, int $pageNumber, ?string $fileHash = null, ?string $customCacheDir = null): ?array
    {
        $hash = $fileHash ?: $this->getFileHash($pdfPath);
        $cacheDir = $customCacheDir ?: $this->getCacheDir($hash);
        $pageFile = $cacheDir . DIRECTORY_SEPARATOR . sprintf('page_%04d.json', $pageNumber);

        if (file_exists($pageFile)) {
            $data = json_decode(file_get_contents($pageFile), true);
            if (is_array($data)) {
                return $data;
            }
        }

        // Jika belum ada di cache, jalankan extract_page on-demand
        $result = $this->runPython(['extract_page', $pdfPath, (string)$pageNumber], 30);

        if (!$result->successful()) {
            Log::warning("Gagal ekstrak halaman {$pageNumber}: " . $result->errorOutput());
            return null;
        }

        $data = json_decode(trim($result->output()), true);
        if (!$data || isset($data['error'])) {
            return null;
        }

        file_put_contents($pageFile, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $data;
    }

    /**
     * Render satu halaman PDF ke file gambar PNG.
     * Mengembalikan absolute path file PNG.
     */
    public function renderPage(string $pdfPath, int $pageNumber, int $dpi = 150, ?string $fileHash = null, ?string $customCacheDir = null): ?string
    {
        $hash = $fileHash ?: $this->getFileHash($pdfPath);
        $cacheDir = $customCacheDir ?: $this->getCacheDir($hash);
        $imagesDir = $cacheDir . DIRECTORY_SEPARATOR . 'images';
        if (!file_exists($imagesDir)) {
            @mkdir($imagesDir, 0755, true);
        }

        $outputPath = $imagesDir . DIRECTORY_SEPARATOR . sprintf('page_%04d_%ddpi.png', $pageNumber, $dpi);

        if (file_exists($outputPath) && filesize($outputPath) > 0) {
            return $outputPath;
        }

        $result = $this->runPython(['render_page', $pdfPath, (string)$pageNumber, $outputPath, (string)$dpi], 45);

        if (!$result->successful() || !file_exists($outputPath)) {
            Log::warning("Gagal me-render halaman {$pageNumber} ke PNG: " . $result->errorOutput());
            return null;
        }

        return $outputPath;
    }

    /**
     * Cari teks tertentu pada halaman dan kembalikan bounding box-nya.
     */
    public function findText(string $pdfPath, int $pageNumber, string $targetText): array
    {
        $result = $this->runPython(['find_text', $pdfPath, (string)$pageNumber, $targetText], 15);

        if (!$result->successful()) {
            return ['found' => false, 'instances' => []];
        }

        $data = json_decode(trim($result->output()), true);
        return $data ?: ['found' => false, 'instances' => []];
    }

    /**
     * Analisis narasi, layout dua kolom, penanda rincian, hanging indent, dan tabel dwibahasa.
     */
    public function getNarrativeAnalysis(string $pdfPath, ?string $fileHash = null): array
    {
        $hash = $fileHash ?: $this->getFileHash($pdfPath);
        $cacheDir = $this->getCacheDir($hash);
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'narrative_analysis.json';

        if (file_exists($cacheFile)) {
            $cached = json_decode(file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        }

        $result = $this->runPython(['narrative_analysis', $pdfPath], 120);

        if (!$result->successful()) {
            Log::warning('Analisis narasi gagal: ' . $result->errorOutput());
            return [];
        }

        $data = json_decode(trim($result->output()), true);
        if (!$data || isset($data['error'])) {
            Log::warning('Output analisis narasi tidak valid: ' . ($data['error'] ?? 'Unknown error'));
            return [];
        }

        file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $data;
    }
}
