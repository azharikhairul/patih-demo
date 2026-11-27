<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar pada titik aman pipeline pemeriksaan ketika petugas meminta pembatalan
 * (inspection_runs.cancel_requested = true). Ditangkap oleh RunPublicationInspectionJob.
 */
class InspectionCancelledException extends RuntimeException
{
}
