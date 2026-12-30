<?php

declare(strict_types=1);

use App\Enums\AircraftState;
use App\Enums\AircraftStatus;
use App\Features\Aircraft\Actions\AirframeWeights;
use App\Features\Aircraft\Actions\GenerateRegistration;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\SimBriefAircraft;
use App\Models\SimBriefAirframe;
use App\Models\Subfleet;
use App\Services\SimBriefService;
use App\Support\ICAO;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
});

function airframe(string $icao, string $name, string $basetype, int $oew): void
{
    SimBriefAirframe::create([
        'icao'    => $icao,
        'name'    => $name,
        'options' => json_encode(['basetype' => $basetype, 'oew' => $oew, 'mzfw' => 138300, 'mtow' => 174200, 'mlw' => 146300, 'wgtunits' => 'LBS']),
    ]);
}

it('generates identifiers in the right format that no aircraft has, deleted ones included', function (): void {
    // North Korea's format holds 1000 marks: take all but one, as deleted aircraft.
    $subfleet = Subfleet::factory()->create(['airline_id' => Airline::factory()->create(['country' => 'kp'])->id]);
    DB::table('aircraft')->insert(array_map(fn (int $i): array => [
        'subfleet_id'  => $subfleet->id,
        'name'         => 'Taken',
        'registration' => sprintf('P-%03d', $i),
        'deleted_at'   => now(),
    ], range(0, 998)));

    $page = Livewire::test(CreateAircraft::class, ['parentRecord' => $subfleet]);

    foreach (['registration', 'selcal', 'fin', 'hex_code'] as $field) {
        $page->callAction(TestAction::make('generate_'.$field)->schemaComponent($field));
    }

    $data = $page->get('data');

    expect($data['registration'])->toBe('P-999')
        ->and($data['selcal'])->toMatch('/^[A-HJ-MP-S]{2}-[A-HJ-MP-S]{2}$/')
        ->and(count(array_unique(str_split(str_replace('-', '', $data['selcal'])))))->toBe(4)
        ->and($data['selcal'][0] < $data['selcal'][1] && $data['selcal'][3] < $data['selcal'][4])->toBeTrue()
        ->and($data['fin'])->toMatch('/^\d{3,4}$/')
        ->and($data['hex_code'])->toMatch('/^[0-9a-f]{6}$/')
        ->and(Aircraft::count())->toBe(0);
});

it('duplicates an aircraft without its identity or history', function (): void {
    $aircraft = Aircraft::factory()->create([
        'icao'          => 'B738',
        'iata'          => '738',
        'simbrief_type' => 'B738',
        'mtow'          => 174200,
        'fin'           => '101',
        'selcal'        => 'AB-CD',
        'flight_time'   => 600,
        'fuel_onboard'  => 5000,
        'status'        => AircraftStatus::MAINTENANCE,
    ]);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $aircraft->subfleet])
        ->callAction('replicate', ['name' => 'Copy', 'registration' => $aircraft->registration])
        ->assertHasActionErrors(['registration']);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $aircraft->subfleet])
        ->callAction('replicate', ['name' => 'Copy', 'registration' => 'N2COPY'])
        ->assertHasNoActionErrors();

    $copy = Aircraft::firstWhere('registration', 'N2COPY');

    foreach (['subfleet_id', 'icao', 'iata', 'simbrief_type', 'hub_id', 'airport_id'] as $column) {
        expect($copy->getAttribute($column))->toBe($aircraft->fresh()->getAttribute($column));
    }

    expect($copy->name)->toBe('Copy')
        ->and($copy->getRawOriginal('mtow'))->toEqual($aircraft->fresh()->getRawOriginal('mtow'))
        ->and($copy->fin)->toBeNull()
        ->and($copy->selcal)->toBeNull()
        ->and($copy->hex_code)->not->toBe($aircraft->hex_code)
        ->and((float) $copy->flight_time)->toBe(0.0)
        ->and((float) $copy->getRawOriginal('fuel_onboard'))->toBe(0.0)
        ->and($copy->status)->toBe(AircraftStatus::ACTIVE)
        ->and($copy->state)->toBe(AircraftState::PARKED);
});

it('fills the weights of the chosen ICAO in the unit of the site', function (): void {
    updateSetting('units.weight', 'kg');
    airframe('B738', 'Default', 'B738', 91894);

    Livewire::test(CreateAircraft::class, ['parentRecord' => Subfleet::factory()->create()])
        ->set('data.icao', 'B738')
        ->assertSchemaStateSet(['dow' => 41682, 'zfw' => 62732, 'mtow' => 79016, 'mlw' => 66361])
        ->set('data.icao', 'ZZZZ')
        ->assertSchemaStateSet(['dow' => 41682]);
});

it('skips a default airframe that belongs to another type', function (): void {
    updateSetting('units.weight', 'lbs');
    airframe('B738', 'Default', 'BBJ2', 99999);
    airframe('B738', 'PMDG', 'B738', 93175);

    Livewire::test(CreateAircraft::class, ['parentRecord' => Subfleet::factory()->create()])
        ->set('data.icao', 'B738')
        ->assertSchemaStateSet(['dow' => 93175]);
});

it('puts the weights in the page form, unsaved, when the drawer changes the ICAO', function (): void {
    updateSetting('units.weight', 'lbs');
    airframe('B738', 'Default', 'B738', 91894);
    $aircraft = Aircraft::factory()->create(['icao' => 'A320', 'dow' => null]);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $aircraft->subfleet])
        ->callAction('edit', ['icao' => 'B738'], ['recordKey' => $aircraft->getRouteKey()])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(['dow' => 91894.0, 'mlw' => 146300.0]);

    expect($aircraft->fresh()->getRawOriginal('dow'))->toBeNull();
});

it('offers the ICAO once, by aircraft type, found by code or type name', function (): void {
    SimBriefAircraft::create(['icao' => 'B738', 'name' => 'B737-800']);
    airframe('B738', 'Default', 'B738', 91894);
    airframe('B738', 'PMDG (MSFS)', 'B738', 93175);

    $page = Livewire::test(CreateAircraft::class, ['parentRecord' => Subfleet::factory()->create(['type' => 'B738'])])
        ->set('data.icao', 'B738')
        ->assertFormFieldExists('icao', function (Select $icao): bool {
            expect($icao->getOptions())->toBe(['B738' => 'B738 - B737-800'])
                ->and($icao->getSearchResults('737-8'))->toBe(['B738' => 'B738 - B737-800'])
                ->and($icao->getSearchResults('b738'))->toBe(['B738' => 'B738 - B737-800'])
                ->and($icao->getSearchResults('zz9'))->toBe(['ZZ9' => 'ZZ9'])
                ->and($icao->getOptionLabel())->toBe('B738 - B737-800');

            return true;
        });
});

it("keeps the type's own default airframe when a variant brings one too", function (): void {
    $airframe = fn (string $basetype, int $oew): array => [
        'airframe_icao'     => 'B738',
        'airframe_name'     => $basetype,
        'airframe_comments' => 'Default',
        'airframe_id'       => false,
        'airframe_options'  => ['basetype' => $basetype, 'oew' => $oew, 'wgtunits' => 'LBS'],
    ];

    app(SimBriefService::class)->importAircraftAndAirframes([
        ['aircraft_id' => 'B738', 'aircraft_icao' => 'B738', 'aircraft_name' => 'B737-800', 'airframes' => [$airframe('B738', 91894)]],
        ['aircraft_id' => 'BBJ2', 'aircraft_icao' => 'B738', 'aircraft_name' => 'B737 BBJ2', 'airframes' => [$airframe('BBJ2', 101949)]],
    ]);

    $rows = SimBriefAirframe::orderBy('id')->get()
        ->mapWithKeys(fn (SimBriefAirframe $row): array => [$row->name => json_decode((string) $row->options, true)['oew']]);

    expect($rows->all())->toBe(['Default' => 91894, 'Default (BBJ2)' => 101949])
        ->and(SimBriefAircraft::pluck('name', 'icao')->all())->toBe(['B738' => 'B737-800']);
});

it('leaves empty weights empty when a loaded aircraft is saved', function (): void {
    $aircraft = Aircraft::factory()->create();
    DB::table('aircraft')->where('id', $aircraft->id)->update(['dow' => null, 'zfw' => null, 'mtow' => null, 'mlw' => 0]);

    $loaded = Aircraft::find($aircraft->id);
    expect($loaded->dow)->toBeNull()->and($loaded->mtow)->toBeNull()->and($loaded->zfw)->toBeNull();
    $loaded->update(['name' => 'Renamed']);

    $stored = DB::table('aircraft')->where('id', $aircraft->id)->first();

    expect([$stored->dow, $stored->zfw, $stored->mtow])->toBe([null, null, null])
        ->and((float) $stored->mlw)->toBe(0.0);
});

it('makes a hex code inside the block of the country that no aircraft has', function (): void {
    // A block of two, one of them taken by a deleted aircraft.
    config(['aircraft.hex_code.xx' => ['abc000', 'abc001']]);
    Aircraft::factory()->create(['hex_code' => 'ABC000'])->delete();

    expect(ICAO::createHexCode('XX'))->toBe('abc001');

    Aircraft::factory()->create(['hex_code' => 'abc001']);

    // Full: the US block, like a country without one.
    expect(ICAO::createHexCode('xx'))->toMatch('/^a[0-9a-f]{5}$/');
});

it("starts a new aircraft on its subfleet's type when SimBrief knows it", function (): void {
    SimBriefAircraft::create(['icao' => 'B738', 'name' => 'B737-800']);
    SimBriefAirframe::create([
        'icao'    => 'B738',
        'name'    => 'Default',
        'options' => json_encode(['basetype' => 'B738', 'oew' => 91894, 'mtow' => 174200, 'wgtunits' => 'LBS']),
    ]);
    updateSetting('units.weight', 'lbs');

    Livewire::test(CreateAircraft::class, ['parentRecord' => Subfleet::factory()->create(['type' => 'B.738-WL'])])
        ->assertSchemaStateSet(['icao' => 'B738', 'dow' => 91894.0, 'mtow' => 174200.0]);

    Livewire::test(CreateAircraft::class, ['parentRecord' => Subfleet::factory()->create(['type' => 'ZZZZ'])])
        ->assertSchemaStateSet(['icao' => null, 'dow' => null, 'mtow' => null]);
});

it('generates a registration in the duplicate form opened from the subfleet list', function (): void {
    $subfleet = Subfleet::factory()->create(['airline_id' => Airline::factory()->create(['country' => 'de'])->id]);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);

    $list = Livewire::test(AircraftRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class])
        ->mountAction(TestAction::make('replicate')->table($aircraft))
        ->callAction(TestAction::make('generate_registration')->schemaComponent('registration'));

    expect($list->get('mountedActions.0.data.registration'))->toMatch('/^D-[A-Z]{4}$/');
});

it('leaves I and O out of US registrations', function (): void {
    $registrations = implode('', array_map(fn (): string => app(GenerateRegistration::class)->handle('us'), range(1, 100)));

    expect($registrations)->not->toMatch('/[IO]/');
});

it('fills the weights of a type that only has airframes built on another type', function (): void {
    updateSetting('units.weight', 'lbs');
    airframe('E110', 'Some add-on EMB-110', 'SH33', 7837);

    expect(app(AirframeWeights::class)->handle('E110'))->toHaveKey('dow', 7837.0);
});
