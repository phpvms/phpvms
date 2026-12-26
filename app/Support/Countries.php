<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Country;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Cached reader for the countries table.
 */
class Countries
{
    /**
     * Get a select box list of the enabled countries, ordered by name.
     *
     * A stored value that is not selectable (a hidden country, or a legacy
     * value that is not a known code) can be passed in `$include` so an
     * existing record keeps displaying its current value. A known code keeps
     * the stored spelling as its option key (`US` replaces `us`), so the stored
     * value is always a valid option and never has to be rewritten. The list
     * stays ordered by name.
     *
     * @return Collection<string, string>
     */
    public static function getSelectList(?string $include = null): Collection
    {
        $list = collect(self::all())
            ->filter(static fn (array $country): bool => $country['enabled'])
            ->map(static fn (array $country): string => $country['name']);

        if ($include === null || $include === '') {
            return $list;
        }

        $lower = strtolower($include);

        if ($list->has($lower) && $include === $lower) {
            return $list;
        }

        $label = self::name($include) ?? $include;

        return $list->forget($lower)->put($include, $label)->sort(SORT_NATURAL | SORT_FLAG_CASE);
    }

    /**
     * The name of any known country, hidden or not, ignoring case.
     */
    public static function name(?string $code): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        return self::all()[strtolower($code)]['name'] ?? null;
    }

    /**
     * The code of a known country, hidden or not, given as its code or its name.
     */
    public static function codeFor(string $value): ?string
    {
        $value = mb_strtolower(trim($value));

        if (isset(self::all()[$value])) {
            return $value;
        }

        foreach (self::all() as $code => $country) {
            if (mb_strtolower($country['name']) === $value) {
                return (string) $code;
            }
        }

        return null;
    }

    /**
     * Every known country code, hidden or not, lowercase.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_map(strval(...), array_keys(self::all()));
    }

    /**
     * A validation rule that rejects a hidden or unknown country, keeping `$current` valid.
     *
     * @return Closure(string, mixed, Closure): void
     */
    public static function rule(?string $current = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($current): void {
            if (!self::isSelectable(is_string($value) ? $value : null, $current)) {
                $fail(__('validation.in', ['attribute' => $attribute]));
            }
        };
    }

    /**
     * Whether a value may be picked: blank, enabled, or unchanged from the current value.
     */
    public static function isSelectable(?string $code, ?string $current = null): bool
    {
        if ($code === null || $code === '') {
            return true;
        }

        $code = strtolower($code);

        if (self::all()[$code]['enabled'] ?? false) {
            return true;
        }

        return $current !== null && strtolower($current) === $code;
    }

    public static function flush(): void
    {
        Cache::forget(config('cache.keys.COUNTRIES.key'));
    }

    /**
     * @return array<string, array{name: string, enabled: bool}>
     */
    private static function all(): array
    {
        return Cache::remember(
            config('cache.keys.COUNTRIES.key'),
            config('cache.keys.COUNTRIES.time'),
            static fn (): array => Country::query()
                ->orderBy('name')
                ->get(['code', 'name', 'enabled'])
                ->mapWithKeys(static fn (Country $country): array => [
                    $country->code => ['name' => $country->name, 'enabled' => $country->enabled],
                ])
                ->all(),
        );
    }
}
