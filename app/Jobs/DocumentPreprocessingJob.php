<?php

namespace App\Jobs;

use App\Exceptions\PreprocessingCancelledException;
use App\Models\DocumentVersion;
use App\Services\DocumentPreprocessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Job queue untuk menjalankan Document Preprocessing (validasi, ekstraksi teks & metadata,
 * analisis struktur layout, penyusunan teks, dan penyimpanan artefak disk).
 */
class DocumentPreprocessingJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Preprocessing tidak di-retry otomatis untuk mencegah konflik artefak parsial. */
    public int $tries = 1;

    /** Batas waktu eksekusi preprocessing worker (30 menit). */
    public int $timeout = 1800;

    public bool $failOnTimeout = true;

    /** Kunci unik job per DocumentVersion ID untuk mencegah duplicate queue jobs. */
    public int $uniqueFor = 1800;

    public function uniqueId(): string
    {
        return (string) $this->documentVersionId;
    }

    public function __construct(public int $documentVersionId)
    {
        if ($conn = config('queue.preprocessing_connection')) {
            $this->onConnection($conn);
        }
        if ($q = config('queue.preprocessing_queue')) {
            $this->onQueue($q);
        }
    }

    public function handle(DocumentPreprocessingService $preprocessingService): void
    {
        $version = DocumentVersion::find($this->documentVersionId);

        if (!$version) {
            Log::error("DocumentPreprocessingJob: DocumentVersion #{$this->documentVersionId} tidak ditemukan.");
            return;
        }

        // Checkpoint 0: Pengecekan sebelum mulai
        if ($version->cancel_requested || $version->preprocessing_status === DocumentVersion::PREPROCESS_CANCELLED) {
            $this->finalizeCancellation($version);
            return;
        }

        // Update status saat job mulai berjalan
        $version->update([
            'preprocessing_status' => DocumentVersion::PREPROCESS_PROCESSING,
            'preprocessing_progress' => 0,
            'preprocessing_stage' => 'Memulai preprocessing',
            'preprocessing_started_at' => $version->preprocessing_started_at ?? now(),
            'preprocessing_error' => null,
        ]);

        try {
            $preprocessingService->preprocess($version);
        } catch (PreprocessingCancelledException $e) {
            $this->finalizeCancellation($version);
        } catch (Throwable $e) {
            Log::error("DocumentPreprocessingJob #{$this->documentVersionId} gagal: " . $e->getMessage(), [
                'document_version_id' => $this->documentVersionId,
                'exception' => $e,
            ]);
            $this->finalizeFailure($version, $e->getMessage());
        }
    }

    /**
     * Dipanggil Laravel jika job gagal di luar handle() (misal timeout atau worker mati).
     */
    public function failed(?Throwable $e): void
    {
        $version = DocumentVersion::find($this->documentVersionId);
        if ($version && $version->preprocessing_status === DocumentVersion::PREPROCESS_PROCESSING) {
            $this->finalizeFailure($version, $e?->getMessage() ?? 'Job preprocessing gagal dieksekusi.');
        }
    }

    protected function finalizeCancellation(DocumentVersion $version): void
    {
        $version->update([
            'preprocessing_status' => DocumentVersion::PREPROCESS_CANCELLED,
            'preprocessing_stage' => 'Preprocessing dibatalkan',
            'cancel_requested' => true,
        ]);
    }

    protected function finalizeFailure(DocumentVersion $version, string $errorMessage): void
    {
        $version->update([
            'preprocessing_status' => DocumentVersion::PREPROCESS_FAILED,
            'preprocessing_stage' => 'Preprocessing gagal',
            'preprocessing_error' => $errorMessage,
        ]);
    }
}
