<?php

declare(strict_types=1);

use App\Filament\Resources\Airports\Pages\EditAirport;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Airport;
use App\Models\Country;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Forms\Components\Select;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('hides a disabled country from the user form', function (): void {
    Country::find('fr')->update(['enabled' => false]);
    $user = User::factory()->create(['country' => 'us']);

    livewire(EditUser::class, ['record' => $user->id])
        ->assertFormFieldExists('country', fn (Select $field): bool => !array_key_exists('fr', $field->getOptions()) && array_key_exists('us', $field->getOptions()));
});

it('keeps a hidden country selectable on its own record', function (): void {
    Country::find('fr')->update(['enabled' => false]);
    $user = User::factory()->create(['country' => 'fr', 'home_airport_id' => Airport::factory()->create()->id]);

    livewire(EditUser::class, ['record' => $user->id])
        ->assertFormFieldExists('country', fn (Select $field): bool => array_key_exists('fr', $field->getOptions()))
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh()->country)->toBe('fr');
});

it('loads the airport form for a free-text country', function (): void {
    $airport = Airport::factory()->create(['country' => 'United States']);

    livewire(EditAirport::class, ['record' => $airport->id])
        ->assertSuccessful()
        ->assertSchemaStateSet(['country' => 'United States']);
});

it('shows hidden country names on the pilots list', function (): void {
    Country::find('fr')->update(['enabled' => false]);
    User::factory()->create(['country' => 'fr']);

    $this->get(route('frontend.users.index'))->assertSee('France');
});

it('keeps an uppercase stored airport country', function (): void {
    $airport = Airport::factory()->create(['country' => 'US']);

    livewire(EditAirport::class, ['record' => $airport->id])
        ->assertSchemaStateSet(['country' => 'US'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($airport->fresh()->country)->toBe('US');
});

it('keeps a hidden country selected on the seven profile edit page', function (): void {
    updateSetting('general.theme', 'seven');
    Country::find('fr')->update(['enabled' => false]);
    $user = User::factory()->create(['country' => 'fr']);

    $response = $this->actingAs($user)
        ->get(route('frontend.profile.edit', ['profile' => $user->id]))
        ->assertOk();

    expect($response->getContent())->toMatch('/<option value="fr"\s+selected\s*>/');
});

it('keeps the deprecated country view variable for legacy themes', function (): void {
    $this->get(route('frontend.users.index'))->assertViewHas('country');
});
