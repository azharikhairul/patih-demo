<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar ketika seluruh evaluasi aturan AI mengalami kegagalan teknis (total failure).
 * Menandakan proses pemeriksaan tidak dapat diselesaikan secara normal dan
 * hasil historis pemeriksaan sebelumnya tidak boleh ditimpa/dihapus.
 */
class AiInspectionFailedException extends RuntimeException
{
    protected array $failureDetails;

    public function __construct(string $message = "", array $failureDetails = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->failureDetails = $failureDetails;
    }

    public function getFailureDetails(): array
    {
        return $this->failureDetails;
    }
}
