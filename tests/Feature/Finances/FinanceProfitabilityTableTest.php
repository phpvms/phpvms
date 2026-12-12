<?php

declare(strict_types=1);

use App\Filament\Widgets\Finances\FinanceProfitabilityTable;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Pirep;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;

use function Pest\Livewire\livewire;

/**
 * Zero is stored as NULL, the shape JournalService::post() writes for the missing side.
 */
function profitPirepTx(Pirep $pirep, int $credit, int $debit): void
{
    JournalTransactionsFactory::new()->create([
        'journal_id'     => Airline::find($pirep->airline_id)->journal->id,
        'credit'         => $credit ?: null,
        'debit'          => $debit ?: null,
        'currency'       => 'USD',
        'post_date'      => '2026-03-10',
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => $pirep->id,
    ]);
}

/**
 * @return array<string, mixed>
 */
function profitFilters(): array
{
    return ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => []]];
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('ranks routes by net', function (): void {
    profitPirepTx(Pirep::factory()->create(['dpt_airport_id' => 'KJFK', 'arr_airport_id' => 'EGLL']), 90000, 10000);
    profitPirepTx(Pirep::factory()->create(['dpt_airport_id' => 'EGLL', 'arr_airport_id' => 'KJFK']), 20000, 5000);

    livewire(FinanceProfitabilityTable::class, profitFilters())
        ->assertCanSeeTableRecords(['route|KJFK|EGLL|USD', 'route|EGLL|KJFK|USD'], inOrder: true)
        ->assertSee('KJFK → EGLL')
        ->assertSee('$800.00');
});

it('switches to aircraft', function (): void {
    $aircraft = Aircraft::factory()->create(['registration' => 'N123AB']);
    profitPirepTx(Pirep::factory()->create(['aircraft_id' => $aircraft->id]), 50000, 0);

    livewire(FinanceProfitabilityTable::class, profitFilters())
        ->call('setDimension', 'aircraft')
        ->assertSet('dimension', 'aircraft')
        ->assertCanSeeTableRecords(["aircraft|{$aircraft->id}|USD"])
        ->assertSee('N123AB');
});

it('sorts losers first when net is sorted ascending', function (): void {
    profitPirepTx(Pirep::factory()->create(['dpt_airport_id' => 'KJFK', 'arr_airport_id' => 'EGLL']), 90000, 10000);
    profitPirepTx(Pirep::factory()->create(['dpt_airport_id' => 'LFPG', 'arr_airport_id' => 'EDDF']), 1000, 30000);

    livewire(FinanceProfitabilityTable::class, profitFilters())
        ->sortTable('net', 'asc')
        ->assertCanSeeTableRecords(['route|LFPG|EDDF|USD', 'route|KJFK|EGLL|USD'], inOrder: true);
});

it('pages routes with an equal net in route order', function (string $sort): void {
    $routes = ['LFPG', 'KJFK', 'EGLL', 'EDDF', 'CYYZ', 'RJTT', 'OMDB', 'YSSY', 'KLAX', 'LEMD', 'LIRF'];
    foreach ($routes as $dpt) {
        profitPirepTx(Pirep::factory()->create(['dpt_airport_id' => $dpt, 'arr_airport_id' => 'ZZZZ']), 5000, 1000);
    }

    $keys = collect($routes)->sort()->values()->map(fn (string $dpt): string => "route|{$dpt}|ZZZZ|USD");

    $component = livewire(FinanceProfitabilityTable::class, profitFilters());
    if ($sort !== 'default') {
        $component->sortTable($sort, 'desc');
    }

    $component
        ->assertCanSeeTableRecords($keys->take(10)->all(), inOrder: true)
        ->assertCanNotSeeTableRecords($keys->skip(10)->all())
        ->call('gotoPage', 2, 'page')
        ->assertCanSeeTableRecords($keys->skip(10)->all())
        ->assertCanNotSeeTableRecords($keys->take(10)->all());
})->with(['default', 'net', 'flights']);

it('ignores rows not tied to a PIREP', function (): void {
    $airline = Airline::factory()->create();
    JournalTransactionsFactory::new()->create([
        'journal_id' => $airline->journal->id,
        'credit'     => 99900,
        'debit'      => null,
        'currency'   => 'USD',
        'post_date'  => '2026-03-10',
    ]);

    livewire(FinanceProfitabilityTable::class, profitFilters())
        ->assertCountTableRecords(0);
});

it('renders empty without PIREP rows', function (): void {
    livewire(FinanceProfitabilityTable::class, profitFilters())
        ->assertSuccessful()
        ->assertCountTableRecords(0);
});
