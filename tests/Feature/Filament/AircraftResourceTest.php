<?php

declare(strict_types=1);

use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\SimBriefAirframe;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('renders the icao airframe dropdown with the stored value resolved from the airframes table', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    createAdminUser();
    $aircraft = Aircraft::factory()->create(['icao' => 'B738']);

    SimBriefAirframe::create([
        'icao'        => 'B738',
        'name'        => 'iniBuilds (MSFS) - 737-800',
        'airframe_id' => '3_1677576294832',
    ]);

    // The icao select is an identity field, so it lives in the overview's
    // drawer rather than the page form. The drawer's modal body is rendered
    // client-side, so read the resolved label off the mounted schema.
    $page = Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ])
        ->mountAction('edit', ['recordKey' => $aircraft->getRouteKey()])
        ->assertHasNoActionErrors();

    $drawer = $page->instance();

    /** @var Select $icao */
    $icao = $drawer->getSchema($drawer->getMountedActionSchemaName())
        ->getComponent(fn (Component $component): bool => $component instanceof Select && $component->getName() === 'icao');

    expect($icao->getOptionLabel())->toBe('B738 - iniBuilds (MSFS) - 737-800');
});

it('takes weights in the admin unit and stores them in the internal unit', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    updateSetting('units.weight', 'kg');
    $subfleet = Subfleet::factory()->create();

    Livewire::test(CreateAircraft::class, ['parentRecord' => $subfleet])
        ->fillForm(['name' => 'Metric', 'registration' => 'N1KG', 'status' => 'A', 'mtow' => 1000])
        ->call('create')
        ->assertHasNoFormErrors();

    $aircraft = Aircraft::firstWhere('registration', 'N1KG');
    expect((float) $aircraft->getRawOriginal('mtow'))->toEqualWithDelta(2204.62, 0.01)
        ->and($aircraft->getRawOriginal('dow'))->toBeNull();

    // A fraction the form rounds away must survive an untouched save.
    DB::table('aircraft')->where('id', $aircraft->id)->update(['mtow' => 100000.37]);
    $edit = fn () => Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $subfleet]);
    $stored = fn (string $column) => DB::table('aircraft')->where('id', $aircraft->id)->value($column);

    $edit()->assertSchemaStateSet(['mtow' => 45359, 'dow' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $stored('mtow'))->toBe(100000.37)
        ->and($stored('dow'))->toBeNull();

    $edit()->fillForm(['mtow' => 2000])->call('save')->assertHasNoFormErrors();

    expect((float) $stored('mtow'))->toEqualWithDelta(4409.25, 0.01);
});
