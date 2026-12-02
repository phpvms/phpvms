<?php

declare(strict_types=1);

namespace App\Features\AircraftHolds\Support;

use App\Models\Aircraft;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Arr;

/**
 * Writes the hold columns of an aircraft with a conditional update, so two
 * writers racing for the same row can never both win. Internal to the hold
 * actions: other code calls the actions.
 */
final readonly class HoldWriter
{
    /** @var list<string> */
    public const array COLUMNS = ['held_by_type', 'held_by_id', 'held_for_user_id', 'held_until'];

    /** How many times a write is tried when the row changes between read and write. */
    private const int ATTEMPTS = 2;

    /**
     * Read the row, and when $accepts allows it, write $new over its hold if the
     * row has not changed since. Reads again and retries once if it has.
     *
     * @param  Closure(Aircraft): bool $accepts given the current row
     * @param  array<string, mixed>    $new     hold columns to write
     * @return Aircraft|null           the row as it was before the write, or null when
     *                                 nothing was written
     */
    public function replace(Aircraft $aircraft, Closure $accepts, array $new): ?Aircraft
    {
        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $current = $this->read($aircraft);

            if (!$accepts($current)) {
                return null;
            }

            if ($this->compareAndSet($aircraft, Arr::only($current->getRawOriginal(), self::COLUMNS), $new)) {
                return $current;
            }
        }

        return null;
    }

    /**
     * Update the row only while each expected column still holds its stored value.
     * Expected values must be raw values as read from the row, so no date
     * formatting can cause a false mismatch. Dates in $new are written in UTC.
     *
     * @param array<string, mixed> $expected column => raw stored value, null for NULL
     * @param array<string, mixed> $new      column => value to write
     */
    public function compareAndSet(Aircraft $aircraft, array $expected, array $new): bool
    {
        $new = array_map(
            fn (mixed $value): mixed => $value instanceof DateTimeInterface ? CarbonImmutable::instance($value)->utc() : $value,
            $new,
        );

        $query = $aircraft->getConnection()
            ->table($aircraft->getTable())
            ->where($aircraft->getKeyName(), $aircraft->getKey());

        foreach ($expected as $column => $value) {
            if ($value === null) {
                $query->whereNull($column);
            } else {
                $query->where($column, $value);
            }
        }

        $stillExpected = clone $query;

        // MySQL counts changed rows, not matched ones, so a write of the values
        // already stored reports 0. The row still matching means it was that.
        if ($query->update($new) === 0 && !$stillExpected->exists()) {
            return false;
        }

        $aircraft->forceFill($new)->syncOriginalAttributes(array_keys($new));
        $aircraft->unsetRelation('heldBy')->unsetRelation('heldFor');

        return true;
    }

    /**
     * The aircraft as stored now, deleted or not.
     */
    public function read(Aircraft $aircraft): Aircraft
    {
        return Aircraft::withTrashed()->whereKey($aircraft->getKey())->firstOrFail();
    }
}
