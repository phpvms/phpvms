<?php

declare(strict_types=1);

namespace App\Features\Fleet\Exceptions;

use RuntimeException;

/**
 * Thrown when a saved group no longer holds what the admin was shown, so using
 * it would change what flights accept.
 */
class FleetGroupChanged extends RuntimeException {}
