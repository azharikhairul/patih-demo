<?php

namespace App\Jobs;

use App\Exceptions\InspectionCancelledException;
use App\Models\InspectionRun;
use App\Services\AiInspectionService;
use App\Services\AuditLogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menjalankan pipeline pemeriksaan publikasi (AiInspectionService::inspect) di background worker,
 * sehingga HTTP request "Mulai Pemeriksaan" langsung kembali dan browser bebas bernavigasi.
 *
 * Menggunakan mesin evaluasi deterministik PyMuPDF (PubCheck 3.0) 100% mandiri tanpa API Key.
 */
class RunPublicationInspectionJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Pemeriksaan tidak di-retry otomatis (hasil parsial tidak boleh tertimpa ganda). */
    public int $tries = 1;

    /** Batas eksekusi job (detik). */
    public int $timeout = 3600;

    public bool $failOnTimeout = true;

    /** Kunci unik job per InspectionRun untuk mencegah duplicate background job. */
    public int $uniqueFor = 3600;

    public function uniqueId(): string
    {
        return (string) $this->inspectionRunId;
    }

    /** Interval minimum penulisan progres & pengecekan cancel ke DB (detik). */
    protected const WRITE_THROTTLE_SECONDS = 0.5;

    public function __construct(public int $inspectionRunId)
    {
        if ($conn = config('queue.inspection_connection')) {
            $this->onConnection($conn);
        }
        if ($q = config('queue.inspection_queue')) {
            $this->onQueue($q);
        }
    }

    public function handle(AiInspectionService $aiService): void
    {
        $run = InspectionRun::find($this->inspectionRunId);

        // Checkpoint 1: Pengecekan sebelum mulai
        if (!$run || $run->isFinished() || $run->status === InspectionRun::STATUS_CANCELLED || $run->cancel_requested) {
            if ($run && ($run->cancel_requested || $run->status === InspectionRun::STATUS_CANCELLED)) {
                $this->finalize($run, InspectionRun::STATUS_CANCELLED, 'Pemeriksaan dibatalkan sebelum diproses');
            }
            return;
        }

        $version = $run->version;
        if (!$version) {
            $this->finalize($run, InspectionRun::STATUS_FAILED, 'Gagal', 'Versi dokumen tidak ditemukan.');
            return;
        }

        $run->update([
            'status' => InspectionRun::STATUS_PROCESSING,
            'started_at' => $run->started_at ?? now(),
            'heartbeat_at' => now(),
            'current_stage' => 'Memulai pemeriksaan',
            'total_pages' => (int) ($version->jumlah_halaman ?? 0),
        ]);

        $state = [
            'last_write' => 0.0,
            'last_cancel_check' => 0.0,
            'progress' => 0,
            'stage' => null,
        ];

        $checkCancel = function (bool $force = false) use ($run, &$state) {
            $now = microtime(true);
            if (!$force && ($now - $state['last_cancel_check']) < self::WRITE_THROTTLE_SECONDS) {
                return;
            }
            $state['last_cancel_check'] = $now;
            if ($run->freshCancelRequested()) {
                throw new InspectionCancelledException('Pemeriksaan dibatalkan oleh pengguna.');
            }
        };

        // Daftarkan cancellation checker ke AiInspectionService
        $aiService->setCancellationChecker(function () use ($checkCancel) {
            $checkCancel(true);
        });

        // Reporter progres: dipanggil AiInspectionService di antara tahap pipeline (titik aman).
        $aiService->setProgressReporter(function (string $stage, int $progress, ?int $pagesProcessed = null, ?int $totalPages = null) use ($run, &$state, $checkCancel) {
            $checkCancel(true);

            $progress = max($state['progress'], min(99, $progress));
            $stageChanged = $stage !== $state['stage'];
            $now = microtime(true);
            if (!$stageChanged && $progress === $state['progress'] && ($now - $state['last_write']) < self::WRITE_THROTTLE_SECONDS) {
                return;
            }

            $attrs = [
                'status' => InspectionRun::STATUS_PROCESSING,
                'progress' => $progress,
                'current_stage' => $stage,
                'heartbeat_at' => now(),
            ];
            if ($pagesProcessed !== null) {
                $attrs['pages_processed'] = $pagesProcessed;
            }
            if ($totalPages !== null && $totalPages > 0) {
                $attrs['total_pages'] = $totalPages;
            }
            $run->update($attrs);

            $state['progress'] = $progress;
            $state['stage'] = $stage;
            $state['last_write'] = $now;
        });

        try {
            $result = $aiService->inspect($version);

            // Periksa pembatalan setelah evaluasi selesai
            $checkCancel(true);

            if (($result['status'] ?? null) === 'cancelled') {
                $this->finalize($run, InspectionRun::STATUS_CANCELLED, 'Pemeriksaan dibatalkan');
                return;
            }

            $run->refresh();
            if ($run->cancel_requested || $run->status === InspectionRun::STATUS_CANCELLED) {
                $this->finalize($run, InspectionRun::STATUS_CANCELLED, 'Pemeriksaan dibatalkan');
                return;
            }

            if (($result['status'] ?? null) === 'FAILED' || ($result['success'] ?? true) === false) {
                $errorMsg = $result['error_message'] ?? 'Pemeriksaan gagal dieksekusi.';
                AuditLogService::error(
                    'Pemeriksaan PubCheck Gagal',
                    "Pemeriksaan naskah \"{$version->document?->judul}\" gagal: {$errorMsg}",
                    $version->document?->doc_code ?? $version->document?->kode,
                    ['run_id' => $run->id, 'error' => $errorMsg]
                );
                $this->finalize($run, InspectionRun::STATUS_FAILED, 'Pemeriksaan gagal', $errorMsg);
                return;
            }

            $run->update([
                'status' => InspectionRun::STATUS_COMPLETED,
                'progress' => 100,
                'current_stage' => 'Pemeriksaan selesai',
                'pages_processed' => max($run->pages_processed, $run->total_pages),
                'findings_count' => (int) ($result['findings_count'] ?? 0),
                'completed_at' => now(),
                'heartbeat_at' => now(),
            ]);

            AuditLogService::success(
                'Pemeriksaan PubCheck Selesai',
                "Pemeriksaan naskah \"{$version->document?->judul}\" (versi v{$version->versi}) berhasil diselesaikan dengan " . ((int) ($result['findings_count'] ?? 0)) . " catatan temuan.",
                $version->document?->doc_code ?? $version->document?->kode,
                ['document_id' => $version->document_id, 'version_id' => $version->id, 'run_id' => $run->id]
            );
        } catch (InspectionCancelledException $e) {
            $this->finalize($run, InspectionRun::STATUS_CANCELLED, 'Pemeriksaan dibatalkan');
        } catch (Throwable $e) {
            Log::error("InspectionRun #{$run->id} gagal: " . $e->getMessage(), ['exception' => $e]);
            $this->finalize($run, InspectionRun::STATUS_FAILED, 'Pemeriksaan gagal', $e->getMessage());
        } finally {
            $aiService->setProgressReporter(null);
            $aiService->setCancellationChecker(null);
        }
    }

    /**
     * Dipanggil Laravel jika job gagal di luar handle() (timeout / worker mati).
     */
    public function failed(?Throwable $e): void
    {
        $run = InspectionRun::find($this->inspectionRunId);
        if ($run && $run->isActive()) {
            $this->finalize($run, InspectionRun::STATUS_FAILED, 'Pemeriksaan gagal', $e?->getMessage() ?? 'Job gagal dieksekusi.');
        }
    }

    protected function finalize(InspectionRun $run, string $status, string $stage, ?string $error = null): void
    {
        $data = [
            'status' => $status,
            'current_stage' => $stage,
            'error_message' => $error,
            'completed_at' => $run->completed_at ?? now(),
            'heartbeat_at' => now(),
        ];
        if ($status === InspectionRun::STATUS_CANCELLED) {
            $data['cancel_requested'] = true;
        }
        $run->update($data);
    }
}
