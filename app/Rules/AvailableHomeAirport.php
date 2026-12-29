<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Airport;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * With "Hubs as home airport" on, a pilot's home is a hub their airline can use.
 */
final readonly class AvailableHomeAirport implements ValidationRule
{
    private ?string $airlineId;

    /**
     * @param mixed     $airlineId the airline from the same form, not validated yet
     * @param User|null $pilot     the pilot being edited; what they already have still saves
     */
    public function __construct(mixed $airlineId, private ?User $pilot = null)
    {
        $this->airlineId = is_scalar($airlineId) ? (string) $airlineId : null;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!setting('operations.home_hubs_only')) {
            return;
        }

        if ($this->pilot instanceof User
            && (string) $this->pilot->airline_id === $this->airlineId
            && (string) $this->pilot->home_airport_id === (string) $value) {
            return;
        }

        // On PostgreSQL, text in an integer comparison is an error, not a miss.
        $airlineId = ctype_digit((string) $this->airlineId) ? $this->airlineId : null;

        if (!Airport::query()->hubFor($airlineId)->whereKey($value)->exists()) {
            $fail(__('airports.hub_not_available'));
        }
    }
}
