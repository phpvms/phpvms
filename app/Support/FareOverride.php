<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\FareOverrideType;
use Illuminate\Database\Eloquent\Relations\Pivot;
use InvalidArgumentException;
use Stringable;

/**
 * A fare's price, cost or capacity as changed by a subfleet or a flight: a fixed
 * amount, or a percentage of the value it replaces. The only place that reads or
 * writes the text form ("50", "50%") used by CSV files, RouteForge and addons.
 */
final readonly class FareOverride implements Stringable
{
    /** The fare fields that take an amount or a percentage. */
    public const array FIELDS = ['price', 'cost', 'capacity'];

    /** What the decimal(12, 4) columns hold. */
    public const float MAX = 99999999.9999;

    public function __construct(public float $value, public FareOverrideType $type) {}

    /**
     * "50%" is 50 percent of the value; a sign makes it a change, so "+10%" is
     * 110 percent and "-5%" is 95 percent. Blank text is no override.
     *
     * @throws InvalidArgumentException when the text is not a usable number
     */
    public static function parse(int|float|string|null $text): ?self
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }

        $isPercent = str_ends_with($text, '%');
        $number = $isPercent ? rtrim(substr($text, 0, -1)) : $text;
        $value = is_numeric($number) ? (float) $number : null;

        if ($value !== null && $isPercent && in_array($number[0], ['+', '-'], true)) {
            $value += 100;
        }

        if ($value === null || $value < 0 || $value > self::MAX) {
            throw new InvalidArgumentException(sprintf('"%s" is not a fare amount or percentage', $text));
        }

        return new self(round($value, 4), $isPercent ? FareOverrideType::Percent : FareOverrideType::Amount);
    }

    /** The override a flight_fare or subfleet_fare row holds for a field. */
    public static function fromPivot(Pivot $pivot, string $field): ?self
    {
        $value = $pivot->getAttribute($field);
        if (blank($value)) {
            return null;
        }

        $type = $pivot->getAttribute($field.'_type') ?? FareOverrideType::Amount;

        return new self((float) $value, $type instanceof FareOverrideType ? $type : FareOverrideType::from($type));
    }

    /**
     * Turn the text in a set of overrides into columns. A field that comes with
     * its type must already be a plain number.
     *
     * @param  array<string, mixed> $overrides
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    public static function toColumns(array $overrides): array
    {
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $overrides)) {
                continue;
            }

            $override = array_key_exists($field.'_type', $overrides)
                ? self::fromTyped($overrides[$field], $overrides[$field.'_type'])
                : self::parse($overrides[$field]);
            $overrides[$field] = $override?->value;
            $overrides[$field.'_type'] = $override->type ?? FareOverrideType::Amount;
        }

        return $overrides;
    }

    /** @throws InvalidArgumentException */
    private static function fromTyped(mixed $value, mixed $type): ?self
    {
        $type = $type instanceof FareOverrideType ? $type : FareOverrideType::tryFrom((string) $type);
        $override = self::parse($value);

        if (!$type instanceof FareOverrideType || $override?->type === FareOverrideType::Percent) {
            throw new InvalidArgumentException('A fare override with a type takes a plain number');
        }

        return $override instanceof self ? new self($override->value, $type) : null;
    }

    public function applyTo(float $value): float
    {
        return $this->type === FareOverrideType::Percent
            ? Math::getPercent($value, $this->value)
            : $this->value;
    }

    public function __toString(): string
    {
        $number = rtrim(rtrim(number_format($this->value, 4, '.', ''), '0'), '.');

        return $this->type === FareOverrideType::Percent ? $number.'%' : $number;
    }
}
