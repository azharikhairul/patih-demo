<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

class DeterministicPublicationInspectionService
{
    /**
     * Jalankan pemeriksaan deterministik pada file PDF menggunakan audit_engine.py (PyMuPDF).
     *
     * @param string $pdfPath
     * @param string|null $customTitle
     * @return array
     */
    public function inspect(string $pdfPath, ?string $customTitle = null): array
    {
        if (!file_exists($pdfPath)) {
            Log::warning("DeterministicPublicationInspectionService: Berkas tidak ditemukan di [{$pdfPath}]");
            return $this->getEmptyResult('Berkas PDF tidak ditemukan.');
        }

        $scriptPath = base_path('scripts/audit_engine.py');
        if (!file_exists($scriptPath)) {
            Log::error("DeterministicPublicationInspectionService: Script audit_engine.py tidak ditemukan di [{$scriptPath}]");
            return $this->getEmptyResult('Script audit engine tidak tersedia.');
        }

        $pythonExecutable = $this->resolvePythonBinary();

        $args = [$pythonExecutable, $scriptPath, $pdfPath];
        if ($customTitle) {
            $args[] = $customTitle;
        }

        $env = array_merge($_ENV, $_SERVER, [
            'SYSTEMROOT' => getenv('SYSTEMROOT') ?: (isset($_SERVER['SYSTEMROOT']) ? $_SERVER['SYSTEMROOT'] : 'C:\\Windows'),
            'WINDIR' => getenv('WINDIR') ?: (isset($_SERVER['WINDIR']) ? $_SERVER['WINDIR'] : 'C:\\Windows'),
            'PATH' => getenv('PATH') ?: (isset($_SERVER['PATH']) ? $_SERVER['PATH'] : 'C:\\Windows\\system32;C:\\Windows'),
            'TEMP' => getenv('TEMP') ?: sys_get_temp_dir(),
            'TMP' => getenv('TMP') ?: sys_get_temp_dir(),
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUTF8' => '1',
        ]);

        try {
            $process = new Process($args, null, $env);
            $process->setTimeout(180);
            $process->run();

            if (!$process->isSuccessful()) {
                $errorOutput = $process->getErrorOutput() ?: $process->getOutput();
                Log::warning("DeterministicPublicationInspectionService process error: {$errorOutput}");
                return $this->getEmptyResult("Gagal mengeksekusi audit engine: " . substr($errorOutput, 0, 200));
            }

            $output = trim($process->getOutput());
            $decoded = json_decode($output, true);

            if (!is_array($decoded) || isset($decoded['error'])) {
                $errMsg = $decoded['error'] ?? 'Respons audit engine tidak valid.';
                Log::warning("DeterministicPublicationInspectionService JSON decode error: {$errMsg}");
                return $this->getEmptyResult($errMsg);
            }

            return $decoded;
        } catch (Throwable $e) {
            Log::error("DeterministicPublicationInspectionService exception: " . $e->getMessage());
            return $this->getEmptyResult($e->getMessage());
        }
    }

    /**
     * Dapatkan path binary python aktif di sistem (Laragon / Windows / OS).
     */
    protected function resolvePythonBinary(): string
    {
        // 1. Cek env PYTHON_BINARY / PYTHON_BIN
        $envPython = env('PYTHON_BINARY') ?: env('PYTHON_BIN');
        if ($envPython && (file_exists($envPython) || !str_contains($envPython, DIRECTORY_SEPARATOR))) {
            return $envPython;
        }

        // 2. Cek path python Laragon spesifik jika di Windows
        $laragonPython = 'C:\\laragon\\bin\\python\\python-3.10\\python.exe';
        if (PHP_OS_FAMILY === 'Windows' && file_exists($laragonPython)) {
            return $laragonPython;
        }

        // 3. Di Linux/Unix, prioritaskan python3
        if (PHP_OS_FAMILY !== 'Windows') {
            if (file_exists('/usr/bin/python3')) {
                return '/usr/bin/python3';
            }
            if (file_exists('/usr/local/bin/python3')) {
                return '/usr/local/bin/python3';
            }
            if (file_exists('/usr/bin/python')) {
                return '/usr/bin/python';
            }
            return 'python3';
        }

        // 4. Fallback ke 'python' di PATH
        return 'python';
    }

    /**
     * Fallback struktur kosong yang aman saat engine tidak dapat dieksekusi.
     */
    protected function getEmptyResult(string $message): array
    {
        return [
            'pub_name' => 'Dokumen Publikasi BPS',
            'filename' => '',
            'total_pages' => 0,
            'is_kda' => true,
            'findings' => [],
            'stages' => [],
            'report_txt' => '',
            'stats' => [
                'total_findings' => 0,
                'kritis' => 0,
                'mayor' => 0,
                'minor' => 0,
            ],
            'rule_evaluations' => [],
            'error' => $message,
        ];
    }
}
