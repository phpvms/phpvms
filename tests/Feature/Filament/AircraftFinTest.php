<?php

declare(strict_types=1);

use App\Features\Aircraft\Actions\GenerateFin;
use App\Filament\Imports\AircraftImporter;
use App\Filament\Imports\SubfleetImporter;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Subfleet;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();

    $this->airline = Airline::factory()->create();
    $this->subfleet = Subfleet::factory()->create(['airline_id' => $this->airline->id, 'type' => 'ONE']);
    $this->sibling = Subfleet::factory()->create(['airline_id' => $this->airline->id, 'type' => 'TWO']);
    $this->foreign = Subfleet::factory()->create(['airline_id' => Airline::factory()->create()->id, 'type' => 'OTHER']);
});

/** @param list<array<string, string>> $rows */
function importRows(string $importer, array $rows): array
{
    $path = tempnam(sys_get_temp_dir(), 'fin');

    try {
        $lines = [array_keys($rows[0]), ...array_map(array_values(...), $rows)];
        file_put_contents($path, implode("\n", array_map(fn (array $line): string => implode(',', $line), $lines)));

        return importCsv($importer, $path);
    } finally {
        unlink($path);
    }
}

it('lets two airlines use the same fin', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'fin' => 'F1']);

    Livewire::test(CreateAircraft::class, ['parentRecord' => $this->subfleet])
        ->fillForm(['name' => 'New', 'registration' => 'N100', 'status' => 'A', 'fin' => 'F1'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Aircraft::where('fin', 'F1')->count())->toBe(2);
});

it('rejects a fin used in another subfleet of the airline', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->sibling->id, 'fin' => 'F1']);
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id, 'fin' => 'F2']);

    // A deleted subfleet still counts: it can be restored.
    $this->sibling->delete();

    Livewire::test(CreateAircraft::class, ['parentRecord' => $this->subfleet])
        ->fillForm(['name' => 'New', 'registration' => 'N100', 'status' => 'A', 'fin' => 'F1'])
        ->call('create')
        ->assertHasFormErrors(['fin' => 'unique']);

    Livewire::test(EditAircraft::class, ['record' => $aircraft->getRouteKey(), 'parentRecord' => $this->subfleet])
        ->fillForm(['fin' => 'F1'])
        ->call('save')
        ->assertHasFormErrors(['fin' => 'unique']);
});

it('blames a deleted aircraft only when it belongs to the airline', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'fin' => 'F1'])->delete();
    Aircraft::factory()->create(['subfleet_id' => $this->sibling->id, 'fin' => 'F1']);

    $page = Livewire::test(CreateAircraft::class, ['parentRecord' => $this->subfleet])
        ->fillForm(['name' => 'New', 'registration' => 'N100', 'status' => 'A', 'fin' => 'F1'])
        ->call('create')
        ->assertHasFormErrors(['fin' => 'unique']);

    expect($page->errors()->first('data.fin'))->not->toContain('deleted aircraft');
});

it('names the subfleet of the deleted aircraft when that is deleted too', function (): void {
    $this->sibling->update(['name' => 'Retired']);
    Aircraft::factory()->create(['subfleet_id' => $this->sibling->id, 'registration' => 'N100', 'fin' => 'F1'])->delete();
    $this->sibling->delete();

    $page = Livewire::test(CreateAircraft::class, ['parentRecord' => $this->subfleet])
        ->fillForm(['name' => 'New', 'registration' => 'N100', 'status' => 'A', 'fin' => 'F1'])
        ->call('create')
        ->assertHasFormErrors(['registration' => 'unique', 'fin' => 'unique']);

    expect($page->errors()->first('data.fin'))->toContain('deleted aircraft', 'Retired')
        ->and($page->errors()->first('data.registration'))->toContain('deleted aircraft', 'Retired');
});

it('generates a fin the airline does not use, whatever other airlines use', function (): void {
    $take = fn (Subfleet $subfleet, array $fins) => collect($fins)->chunk(1000)->each(
        fn ($chunk) => DB::table('aircraft')->insert($chunk->map(fn (int $fin): array => [
            'subfleet_id' => $subfleet->id,
            'name'        => 'Taken',
            'fin'         => (string) $fin,
        ])->values()->all())
    );

    // Only 500 is left to the airline, and another airline has it.
    $take($this->sibling, array_diff(range(100, 9999), [500]));
    $take($this->foreign, [500]);

    expect(app(GenerateFin::class)->handle($this->airline->id))->toBe('500');
});

it('imports a fin of another airline but not one the airline has', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'fin' => 'F1']);
    Aircraft::factory()->create(['subfleet_id' => $this->sibling->id, 'fin' => 'F2'])->delete();

    $row = fn (string $registration, string $fin): array => [
        'subfleet' => 'ONE', 'name' => 'New', 'registration' => $registration, 'fin' => $fin, 'status' => 'A', 'state' => '0',
    ];

    $result = importRows(AircraftImporter::class, [$row('N1', 'F1'), $row('N2', 'F2'), $row('N3', ''), $row('N4', '')]);

    expect($result['success'])->toHaveCount(3)
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0])->toContain('FIN')
        ->and(Aircraft::where('registration', 'N1')->value('fin'))->toBe('F1')
        ->and(Aircraft::where('registration', 'N2')->exists())->toBeFalse();

    // The same file again updates its own aircraft.
    expect(importRows(AircraftImporter::class, [$row('N1', 'F1')])['errors'])->toBe([]);
});

it('refuses to import an aircraft into an airline that has its fin, without a fin column', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id, 'fin' => 'F1']);
    $moved = Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'registration' => 'N1', 'fin' => 'F1']);

    $result = importRows(AircraftImporter::class, [
        ['subfleet' => 'ONE', 'name' => 'Moved', 'registration' => 'N1', 'status' => 'A', 'state' => '0'],
    ]);

    expect($result['errors'])->toHaveCount(1)
        ->and($moved->fresh()->subfleet_id)->toBe($this->foreign->id);
});

it('refuses to move a subfleet to an airline that has one of its fins', function (): void {
    Aircraft::factory()->create(['subfleet_id' => $this->subfleet->id, 'fin' => 'F1']);
    $clash = Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'fin' => 'F1']);
    Aircraft::factory()->create(['subfleet_id' => $this->foreign->id, 'fin' => 'F2']);

    $move = fn () => Livewire::test(EditSubfleet::class, ['record' => $this->foreign->getRouteKey()])
        ->callAction('edit', ['airline_id' => $this->airline->id], ['recordKey' => $this->foreign->getRouteKey()]);

    $page = $move()->assertHasActionErrors(['airline_id']);
    expect($page->errors()->first('mountedActions.0.data.airline_id'))->toContain('F1')->not->toContain('F2');

    $import = fn (): array => importRows(SubfleetImporter::class, [
        ['airline' => $this->airline->icao, 'type' => 'OTHER', 'name' => 'Other'],
    ]);
    expect($import()['errors'])->toHaveCount(1)
        ->and($this->foreign->fresh()->airline_id)->not->toBe($this->airline->id);

    $clash->update(['fin' => 'F3']);

    $move()->assertHasNoActionErrors();
    expect($this->foreign->fresh()->airline_id)->toBe($this->airline->id)
        ->and($import()['errors'])->toBe([]);
});
