<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Country;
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
     * existing record keeps displaying its current value.
     *
     * @return Collection<string, string>
     */
    public static function getSelectList(?string $include = null): Collection
    {
        $list = collect(self::all())
            ->filter(static fn (array $country): bool => $country['enabled'])
            ->map(static fn (array $country): string => $country['name']);

        if ($include === null || $include === '' || $list->has(strtolower($include))) {
            return $list;
        }

        $key = array_key_exists(strtolower($include), self::all()) ? strtolower($include) : $include;
        $list->put($key, self::name($include) ?? $include);

        return $list;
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
     * Every known country code, hidden or not, lowercase.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_map(strval(...), array_keys(self::all()));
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
