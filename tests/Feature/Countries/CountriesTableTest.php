<?php

declare(strict_types=1);

use App\Models\Country;
use League\ISO3166\ISO3166;

/**
 * Number of countries shipped by the installed `league/iso3166` release, so
 * the assertions follow the package instead of pinning one version's count.
 */
function isoCountryCount(): int
{
    return count(new ISO3166()->all());
}

it('fills every ISO 3166 country, lowercase and enabled', function (): void {
    expect(Country::count())->toBe(isoCountryCount())
        ->and(Country::find('us')->name)->toBe('United States of America')
        ->and(Country::where('enabled', false)->count())->toBe(0);
});

it('does not overwrite edited rows', function (): void {
    Country::find('fr')->update(['name' => 'France (edited)', 'enabled' => false]);

    (require base_path('database/migrations/2026_11_30_000000_create_countries_table.php'))->fill();

    $france = Country::find('fr');

    expect($france->name)->toBe('France (edited)')
        ->and($france->enabled)->toBeFalse()
        ->and(Country::count())->toBe(isoCountryCount());
});

it('creates factory countries without colliding with seeded codes', function (): void {
    Country::factory()->count(20)->create();

    expect(Country::count())->toBe(isoCountryCount() + 20);
});
