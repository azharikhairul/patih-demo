<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar pada titik checkpoint aman pipeline preprocessing ketika user meminta pembatalan
 * (document_versions.cancel_requested = true). Ditangkap oleh DocumentPreprocessingJob.
 */
class PreprocessingCancelledException extends RuntimeException
{
}
