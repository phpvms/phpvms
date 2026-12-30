<?php

declare(strict_types=1);

use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\SimBriefAircraft;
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
    SimBriefAircraft::create(['icao' => 'B738', 'name' => 'B737-800']);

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

    expect($icao->getOptionLabel())->toBe('B738 - B737-800');
});

it('puts a field error on values the aircraft columns cannot hold', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    $subfleet = Subfleet::factory()->create();

    Livewire::test(CreateAircraft::class, ['parentRecord' => $subfleet])
        ->fillForm([
            'name'         => str_repeat('A', 51),
            'registration' => 'ABCDEFGHIJKL',
            'selcal'       => str_repeat('A', 6),
            'iata'         => str_repeat('A', 13),
            'fin'          => str_repeat('A', 6),
            'hex_code'     => str_repeat('A', 11),
            'dow'          => -1,
            'mtow'         => 100_000_000,
        ])
        ->call('create')
        ->assertHasFormErrors(['name', 'registration', 'selcal', 'iata', 'fin', 'hex_code', 'dow', 'mtow'])
        ->assertSchemaStateSet(['registration' => 'ABCDEFGHIJKL']);
});

it('rejects a registration or fin already used, including by a deleted aircraft', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    $subfleet = Subfleet::factory()->create(['name' => 'Heavies']);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'registration' => 'N100', 'fin' => 'F1']);
    Aircraft::factory()->create(['subfleet_id' => $subfleet->id, 'registration' => 'N200', 'fin' => 'F2'])->delete();

    $page = Livewire::test(CreateAircraft::class, ['parentRecord' => $subfleet])
        ->fillForm(['name' => 'New', 'registration' => 'N100', 'fin' => 'F2'])
        ->call('create')
        ->assertHasFormErrors(['registration' => 'unique', 'fin' => 'unique']);

    expect($page->errors()->first('data.fin'))->toContain('deleted aircraft', 'Heavies');

    $drawer = Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $subfleet])
        ->mountAction('edit', ['recordKey' => $aircraft->getRouteKey()])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->mountAction('edit', ['recordKey' => $aircraft->getRouteKey()])
        ->set('mountedActions.0.data.registration', 'N200')
        ->call('callMountedAction')
        ->assertHasActionErrors(['registration']);

    expect($drawer->errors()->first('mountedActions.0.data.registration'))->toContain('deleted aircraft');

    // Saving the page form must not trip over the record's own fin.
    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $subfleet])
        ->call('save')
        ->assertHasNoFormErrors();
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
