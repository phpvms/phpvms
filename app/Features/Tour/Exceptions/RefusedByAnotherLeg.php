<?php

declare(strict_types=1);

namespace App\Features\Tour\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Thrown when a run cannot take an aircraft because the fleet list of one of
 * its legs still to fly does not accept it. The pilot may still fly the legs
 * that do accept it.
 */
class RefusedByAnotherLeg extends ValidationException {}
