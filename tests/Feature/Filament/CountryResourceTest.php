<?php

declare(strict_types=1);

use App\Filament\Resources\Countries\CountryResource;
use App\Filament\Resources\Countries\Pages\EditCountry;
use App\Filament\Resources\Countries\Pages\ListCountries;
use App\Models\Country;
use App\Models\User;
use App\Policies\Filament\CountryPolicy;
use App\Support\Countries;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Livewire\livewire;

it('authorizes via the country permission', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $policy = new CountryPolicy();

    $user = User::factory()->create();
    expect($policy->viewAny($user))->toBeFalse();

    $user->givePermissionTo('view:country');
    expect($policy->viewAny($user->fresh()))->toBeTrue();

    expect(createAdminUser()->can('view:country'))->toBeTrue();
});

it('lists countries and searches by name', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    livewire(ListCountries::class)
        ->searchTable('France')
        ->assertCanSeeTableRecords([Country::find('fr')])
        ->assertCanNotSeeTableRecords([Country::find('us')]);
});

it('toggles enabled from the table', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    livewire(ListCountries::class)
        ->call('updateTableColumnState', 'enabled', 'fr', false);

    expect(Country::find('fr')->enabled)->toBeFalse()
        ->and(Countries::getSelectList())->not->toHaveKey('fr');
});

it('refuses toggling and bulk changes without edit permission', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('view:country');
    $this->actingAs($viewer->fresh());

    try {
        livewire(ListCountries::class)
            ->call('updateTableColumnState', 'enabled', 'fr', false);
    } catch (AuthorizationException|HttpException) {
        // Refusal is the expected outcome; the stored value is asserted below.
    }

    expect(Country::find('fr')->enabled)->toBeTrue();

    livewire(ListCountries::class)
        ->assertTableBulkActionHidden('disable')
        ->assertTableBulkActionHidden('enable');
});

it('disables countries in bulk', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    livewire(ListCountries::class)
        ->callTableBulkAction('disable', [Country::find('fr'), Country::find('de')]);

    expect(Country::find('fr')->enabled)->toBeFalse()
        ->and(Country::find('de')->enabled)->toBeFalse()
        ->and(Countries::getSelectList())->not->toHaveKeys(['fr', 'de']);
});

it('renames a country', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    livewire(EditCountry::class, ['record' => 'us'])
        ->fillForm(['name' => 'USA'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Countries::name('us'))->toBe('USA');
});

it('offers no create or delete', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    expect(CountryResource::getPages())->not->toHaveKey('create');

    livewire(ListCountries::class)
        ->assertActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');

    livewire(EditCountry::class, ['record' => 'us'])->assertActionDoesNotExist('delete');
});
