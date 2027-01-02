<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Events\UserAccepted;
use App\Filament\RelationManagers\FaresRelationManager;
use App\Filament\Resources\Airlines\Pages\CreateAirline;
use App\Filament\Resources\AwardSnippets\Pages\ManageAwardSnippets;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Resources\Fares\Pages\CreateFare;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\CreateFlight;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\EditFlight;
use App\Filament\Resources\Invites\Pages\ManageInvites;
use App\Filament\Resources\MapLayers\Pages\CreateMapLayer;
use App\Filament\Resources\NavigationItems\Pages\CreateNavigationItem;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\PirepFields\Pages\ManagePirepFields;
use App\Filament\Resources\Ranks\Pages\CreateRank;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Subfleets\Pages\CreateSubfleet;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Typeratings\Pages\CreateTyperating;
use App\Filament\Resources\UserFields\Pages\ManageUserFields;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Rank;
use App\Models\Role;
use App\Models\Subfleet;
use App\Models\Typerating;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    updateSetting('general.invite_only_registrations', true);
});

// SQLite holds anything, so only a form error proves the check.
it('rejects values the columns cannot hold', function (string $page, array $data): void {
    Airline::factory()->create(['icao' => 'DUPX']);
    Fare::factory()->create(['code' => 'DUP'])->delete();
    Rank::factory()->create(['name' => 'Dup'])->delete();
    Typerating::create(['name' => 'Dup', 'type' => 'Dup']);
    Role::create(['name' => 'Dup', 'guard_name' => config('roles.guard', 'web')]);

    $test = Livewire::test($page);

    str_contains($page, '\Manage')
        ? $test->callAction('create', $data)->assertHasFormErrors(array_keys($data))
        : $test->fillForm($data)->call('create')->assertHasFormErrors(array_keys($data));
})->with([
    'airline'         => [CreateAirline::class, ['icao' => 'dupx', 'name' => str_repeat('a', 51)]],
    'fare'            => [CreateFare::class, ['code' => 'DUP', 'notes' => str_repeat('a', 256), 'price' => -1, 'multiplier' => 10000]],
    'rank'            => [CreateRank::class, ['name' => 'Dup', 'hours' => 1.5, 'acars_base_pay_rate' => 1_000_000]],
    'type rating'     => [CreateTyperating::class, ['name' => 'Dup', 'description' => str_repeat('a', 256)]],
    'role'            => [CreateRole::class, ['name' => 'Dup']],
    'subfleet'        => [CreateSubfleet::class, ['name' => str_repeat('a', 51), 'cruise_speed' => 32768]],
    'user'            => [CreateUser::class, ['name' => str_repeat('a', 256), 'pilot_id' => -1]],
    'map layer'       => [CreateMapLayer::class, ['attribution' => str_repeat('a', 256)]],
    'navigation item' => [CreateNavigationItem::class, ['label' => str_repeat('a', 256)]],
    'page'            => [CreatePage::class, ['name' => str_repeat('a', 256)]],
    'award snippet'   => [ManageAwardSnippets::class, ['description' => str_repeat('a', 256)]],
    'expense'         => [ManageExpenses::class, ['name' => str_repeat('a', 256)]],
    'pirep field'     => [ManagePirepFields::class, ['name' => str_repeat('a', 51)]],
    'user field'      => [ManageUserFields::class, ['name' => str_repeat('a', 201)]],
    'invite'          => [ManageInvites::class, ['usage_limit' => 2_147_483_648]],
]);

it('allows one enabled flight for a flight number, route code and leg', function (): void {
    $bundle = FlightBundle::factory()->create();
    $identity = ['bundle_id' => $bundle->id, 'airline_id' => Airline::factory()->create()->id, 'flight_number' => 100, 'route_code' => null, 'route_leg' => null];
    $taken = Flight::factory()->create($identity);
    $disabled = Flight::factory()->create([...$identity, 'enabled' => false]);

    $create = fn (): mixed => Livewire::test(CreateFlight::class, ['parentRecord' => $bundle])
        ->fillForm(['airline_id' => $identity['airline_id'], 'flight_number' => 100])
        ->call('create');

    $create()->assertHasFormErrors(['flight_number' => __('filament.flights.duplicate')]);

    Livewire::test(EditFlight::class, ['record' => $disabled->getRouteKey(), 'parentRecord' => $bundle])
        ->fillForm(['enabled' => true])
        ->call('save')
        ->assertHasFormErrors(['enabled']);

    // A deleted flight still occupies the index.
    $taken->delete();
    $create()->assertHasFormErrors(['flight_number' => __('filament.flights.duplicate_deleted')]);
});

it('offers no auto-price overrides on flight fares and limits the others', function (): void {
    $fare = Fare::factory()->create();
    $flight = Flight::factory()->create();
    $flight->fares()->attach($fare);
    $subfleet = Subfleet::factory()->create();
    $subfleet->fares()->attach($fare);

    $onFlight = Livewire::test(FaresRelationManager::class, ['ownerRecord' => $flight, 'pageClass' => EditFlight::class]);
    foreach (['pivot.base_price', 'pivot.per_nm', 'pivot.multiplier'] as $column) {
        $onFlight->assertTableColumnHidden($column);
    }

    $onFlight->mountTableAction('edit', $fare)
        ->assertSchemaComponentHidden('per_nm')
        ->setTableActionData(['price' => '-1'])
        ->callMountedTableAction()
        ->assertHasTableActionErrors(['price']);

    Livewire::test(FaresRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class])
        ->assertTableColumnVisible('pivot.base_price')
        ->callTableAction('edit', $fare, ['per_nm' => '-1'])
        ->assertHasTableActionErrors(['per_nm']);

    expect($subfleet->fares()->first()->pivot->per_nm)->toBeNull();
});

it('keeps transferred minutes that are not whole hours', function (): void {
    $user = User::factory()->create([
        'home_airport_id' => Airport::factory()->create()->id,
        'pilot_id'        => 11,
        'transfer_time'   => 90,
    ]);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->transfer_time)->toBe(90);
});

test('a user created in the admin gets the chosen state', function (): void {
    updateSetting('general.invite_only_registrations', false);
    updateSetting('pilots.auto_accept', true);
    Event::fake([UserAccepted::class]);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'pilot_id'        => 4242,
            'name'            => 'New Pilot',
            'email'           => 'new.pilot@phpvms.net',
            'password'        => 'secret-password',
            'airline_id'      => Airline::factory()->create()->id,
            'home_airport_id' => Airport::factory()->create(['hub' => true])->id,
            'rank_id'         => Rank::factory()->create()->id,
            'state'           => UserState::PENDING,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::query()->where('email', 'new.pilot@phpvms.net')->firstOrFail()->state)->toBe(UserState::PENDING);
    Event::assertNotDispatched(UserAccepted::class);
});

test('a user can be created in the admin without a home airport', function (): void {
    Livewire::test(CreateUser::class)
        ->fillForm([
            'pilot_id'        => 4242,
            'name'            => 'New Pilot',
            'email'           => 'new.pilot@phpvms.net',
            'password'        => 'secret-password',
            'airline_id'      => Airline::factory()->create()->id,
            'home_airport_id' => null,
            'rank_id'         => Rank::factory()->create()->id,
            'state'           => UserState::ACTIVE,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::query()->where('email', 'new.pilot@phpvms.net')->firstOrFail()->home_airport_id)->toBeNull();
});
