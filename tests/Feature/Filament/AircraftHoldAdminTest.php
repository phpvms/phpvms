<?php

declare(strict_types=1);

use App\Features\AircraftHolds\Actions\HoldAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    updateSetting('operations.block_aircraft', true);
    $this->seed(RolesPermissionsSeeder::class);
});

/**
 * Hold an aircraft for a bid and return it.
 */
function aircraftHeldByBid(): Aircraft
{
    $aircraft = Aircraft::factory()->create();
    $pilot = User::factory()->create();
    $flight = Flight::factory()->create(['flight_number' => '100']);
    $bid = Bid::factory()->create(['user_id' => $pilot->id, 'flight_id' => $flight->id]);

    app(HoldAircraft::class)->handle($aircraft, $bid, $pilot);

    return $aircraft->fresh();
}

function editAircraftPage(Aircraft $aircraft): Testable
{
    return Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ]);
}

it('shows who holds the aircraft', function (): void {
    $this->actingAs(createAdminUser());
    $aircraft = aircraftHeldByBid();

    editAircraftPage($aircraft)
        ->assertSee(__('aircraft.held_by'))
        ->assertSee('Bid: '.$aircraft->heldBy->flight->ident.' ('.$aircraft->heldFor->ident.')')
        ->assertSee($aircraft->heldFor->ident);
});

it('shows Available when nobody holds it', function (): void {
    $this->actingAs(createAdminUser());
    $aircraft = Aircraft::factory()->create();

    editAircraftPage($aircraft)
        ->assertSee(__('aircraft.held_by'))
        ->assertSee(__('aircraft.available'))
        ->assertActionHidden('releaseHold');
});

it('shows a fallback label for a missing holder class', function (): void {
    $this->actingAs(createAdminUser());
    $aircraft = Aircraft::factory()->create();

    DB::table('aircraft')->where('id', $aircraft->id)->update([
        'held_by_type'     => 'App\\Gone\\Missing',
        'held_by_id'       => '42',
        'held_for_user_id' => null,
        'held_until'       => null,
    ]);

    editAircraftPage($aircraft->fresh())
        ->assertSuccessful()
        ->assertSee('Missing #42')
        ->assertSee(__('aircraft.no_expiry'));
});

it('lets the super admin release a hold', function (): void {
    $this->actingAs(createAdminUser());
    $aircraft = aircraftHeldByBid();

    editAircraftPage($aircraft)
        ->assertActionVisible('releaseHold')
        ->callAction('releaseHold')
        ->assertNotified(__('aircraft.hold_released'));

    $fresh = $aircraft->fresh();
    expect($fresh->held_by_type)->toBeNull()
        ->and($fresh->held_by_id)->toBeNull()
        ->and($fresh->held_for_user_id)->toBeNull()
        ->and($fresh->held_until)->toBeNull();
});

it('hides Release hold from an admin who is not super admin', function (): void {
    $aircraft = aircraftHeldByBid();

    $admin = User::factory()->create();
    foreach (['view:aircraft', 'view-any:aircraft', 'edit:aircraft', 'update:aircraft', 'delete:aircraft'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $admin->givePermissionTo($name);
    }

    $this->actingAs($admin->fresh());

    editAircraftPage($aircraft)
        ->assertSuccessful()
        ->assertActionHidden('releaseHold');

    expect($aircraft->fresh()->isHeld())->toBeTrue();
});
