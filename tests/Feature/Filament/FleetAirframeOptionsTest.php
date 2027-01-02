<?php

declare(strict_types=1);

use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas\AircraftForm;
use App\Models\Aircraft;
use App\Models\SimBriefAircraft;
use App\Models\SimBriefAirframe;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Livewire\Livewire;

/**
 * Both airframe pickers used to open on an empty "Start typing to search"
 * list. They now seed an opening list scoped to the subfleet's type.
 */
beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();

    SimBriefAirframe::create(['icao' => 'B738', 'name' => 'PMDG 737-800', 'airframe_id' => 'a1']);
    SimBriefAirframe::create(['icao' => 'B738', 'name' => 'iniBuilds 737-800', 'airframe_id' => 'a2']);
    SimBriefAirframe::create(['icao' => 'A320', 'name' => 'FlyByWire A320neo', 'airframe_id' => 'a3']);
    SimBriefAircraft::create(['icao' => 'B738', 'name' => 'B737-800']);
    SimBriefAircraft::create(['icao' => 'A320', 'name' => 'A320neo']);
});

function selectOptions(Schema $schema, string $name): array
{
    /** @var Select $select */
    $select = $schema->getComponent(
        fn (Component $component): bool => $component instanceof Select && $component->getName() === $name,
    );

    return $select->getOptions();
}

it('opens the subfleet airframe list on the airframes for its type', function (): void {
    // The variant suffix is stripped, so "B.738-WL" still finds the B738 rows.
    $subfleet = Subfleet::factory()->create(['type' => 'B.738-WL']);

    $options = selectOptions(
        Livewire::test(EditSubfleet::class, ['record' => $subfleet->getRouteKey()])
            ->assertSuccessful()
            ->instance()
            ->getSchema('form'),
        'simbrief_type',
    );

    expect($options)->toHaveKeys(['a1', 'a2'])
        ->and($options)->not->toHaveKey('a3');
});

it('opens the aircraft ICAO list on the parent subfleet type', function (): void {
    $subfleet = Subfleet::factory()->create(['type' => 'B738']);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);

    $page = Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $subfleet,
    ]);

    $options = selectOptions($page->instance()->getSchema('form'), 'icao');

    expect($options)->toHaveKey('B738')
        ->and($options)->not->toHaveKey('A320');
});

it('opens the aircraft airframe list on the ICAO picked in the form, before it is saved', function (): void {
    $aircraft = Aircraft::factory()->create(['icao' => 'B738']);

    $page = Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ])->set('data.icao', 'A320');

    $options = selectOptions($page->instance()->getSchema('form'), 'simbrief_type');

    expect($options)->toHaveKey('a3')
        ->and($options)->not->toHaveKey('a1');
});

it('drops the chosen airframe when the ICAO changes to another type', function (string $airframe, string $icao, string $expected): void {
    $aircraft = Aircraft::factory()->create(['icao' => 'A320', 'simbrief_type' => $airframe]);

    Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ])
        ->set('data.icao', $icao)
        ->assertSchemaStateSet(['simbrief_type' => $expected]);
})->with([
    'airframe of the old type'        => ['a3', 'B738', AircraftForm::USE_SUBFLEET],
    'airframe of the new type'        => ['a1', 'B738', 'a1'],
    'airframe SimBrief does not list' => ['custom_1', 'B738', 'custom_1'],
]);

it('falls back to a general list when the type matches no airframe', function (): void {
    $subfleet = Subfleet::factory()->create(['type' => 'ZZZZ']);

    $options = selectOptions(
        Livewire::test(EditSubfleet::class, ['record' => $subfleet->getRouteKey()])
            ->assertSuccessful()
            ->instance()
            ->getSchema('form'),
        'simbrief_type',
    );

    // An unfiltered slice beats the empty dropdown this replaced.
    expect($options)->toHaveKeys(['a1', 'a2', 'a3']);
});

function aircraftIcaoSearch(string $search): array
{
    $aircraft = Aircraft::factory()->create();

    $instance = Livewire::test(EditAircraft::class, [
        'record'       => $aircraft->getRouteKey(),
        'parentRecord' => $aircraft->subfleet,
    ])->instance();

    /** @var Select $select */
    $select = $instance->getSchema('form')->getComponent(
        fn (Component $component): bool => $component instanceof Select && $component->getName() === 'icao',
    );

    return $select->getSearchResults($search);
}

it('offers the typed aircraft ICAO when no airframe carries it', function (): void {
    expect(aircraftIcaoSearch('c172'))->toBe(['C172' => 'C172']);
});

it('does not duplicate a typed aircraft ICAO that an airframe carries', function (): void {
    expect(array_keys(aircraftIcaoSearch('b738')))->toBe(['B738']);
});

it('does not offer a typed aircraft ICAO longer than the column holds', function (): void {
    expect(array_keys(aircraftIcaoSearch('A320neo')))->toBe(['A320']);
});
