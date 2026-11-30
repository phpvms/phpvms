<?php

declare(strict_types=1);

use App\Models\Country;
use App\Support\Countries;

it('lists only enabled countries', function (): void {
    Country::find('fr')->update(['enabled' => false]);

    $list = Countries::getSelectList();

    expect($list->has('us'))->toBeTrue()
        ->and($list->has('fr'))->toBeFalse();
});

it('includes a hidden country when asked', function (): void {
    Country::find('fr')->update(['enabled' => false]);

    expect(Countries::getSelectList('FR')['fr'])->toBe('France');
});

it('includes a stored value that is not a known code', function (): void {
    expect(Countries::getSelectList('United States')['United States'])->toBe('United States');
});

it('names hidden countries regardless of case', function (): void {
    Country::find('fr')->update(['enabled' => false]);

    expect(Countries::name('FR'))->toBe('France')
        ->and(Countries::name('zz'))->toBeNull()
        ->and(Countries::name(null))->toBeNull();
});

it('checks selectable codes', function (): void {
    expect(Countries::isSelectable(null))->toBeTrue()
        ->and(Countries::isSelectable('us'))->toBeTrue()
        ->and(Countries::isSelectable('zz'))->toBeFalse();

    Country::find('fr')->update(['enabled' => false]);

    expect(Countries::isSelectable('fr'))->toBeFalse()
        ->and(Countries::isSelectable('fr', 'FR'))->toBeTrue();
});

it('flushes the cache when a country is saved', function (): void {
    Countries::getSelectList();

    Country::find('us')->update(['name' => 'Renamed']);

    expect(Countries::getSelectList()['us'])->toBe('Renamed');
});
