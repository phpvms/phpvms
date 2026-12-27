<?php

declare(strict_types=1);

require_once __DIR__.'/Airside/Ofp/Support.php';

use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas\AircraftForm;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

it('keeps the SimBrief type of an aircraft through the upgrade', function (): void {
    $aircraft = Aircraft::factory()->create(['simbrief_type' => '3_1677576294832']);

    // Make the two migrations pending, as on a site that upgrades.
    DB::table('migrations')->whereIn('migration', [
        '2026_07_24_000300_drop_simbrief_type_from_aircraft',
        '2026_12_27_000000_restore_simbrief_type_to_aircraft',
    ])->delete();
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    expect(Schema::hasColumn('aircraft', 'simbrief_type'))->toBeTrue()
        ->and($aircraft->refresh()->simbrief_type)->toBe('3_1677576294832');
});

// No rows here: MySQL and MariaDB commit the test transaction on a schema change.
it('gives the column back to a site that already dropped it', function (): void {
    Schema::dropColumns('aircraft', ['simbrief_type']);
    DB::table('migrations')->where('migration', '2026_12_27_000000_restore_simbrief_type_to_aircraft')->delete();

    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    expect(Schema::hasColumn('aircraft', 'simbrief_type'))->toBeTrue();
});

it('puts the SimBrief type of the aircraft before that of the subfleet in the planning data', function (): void {
    $this->withoutVite();
    $fixture = airsideOfpFixture();
    $fixture['subfleet']->update(['simbrief_type' => 'subfleet_type']);
    $fixture['aircraft']->update(['simbrief_type' => 'aircraft_type']);

    $response = $this->actingAs($fixture['user'])
        ->get('/ofp/planning?flight_id='.$fixture['flight']->id.'&aircraft_id='.$fixture['aircraft']->id)
        ->assertOk();

    preg_match('/<script type="application\/json">(.*?)<\/script>/s', $response->getContent(), $match);

    expect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['providerFields']['type'])->toBe('aircraft_type');
});

it('stores no SimBrief type for the aircraft when the admin chooses "Use subfleet"', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    $subfleet = Subfleet::factory()->create(['simbrief_type' => 'subfleet_type']);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'simbrief_type' => 'aircraft_type']);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $subfleet])
        ->set('data.simbrief_type', AircraftForm::USE_SUBFLEET)
        ->call('save')
        ->assertHasNoErrors();

    expect($aircraft->refresh()->simbrief_type)->toBeNull()
        ->and($aircraft->airframeType())->toBe('subfleet_type');
});
