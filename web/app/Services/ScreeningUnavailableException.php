<?php

namespace App\Services;

use RuntimeException;

/**
 * Raised when the risk screening service cannot deliver a screening result.
 *
 * A session whose screening failed is still stored — the readings are kept
 * and the failure is recorded on the session so it can be re-screened later.
 */
class ScreeningUnavailableException extends RuntimeException
{
}
