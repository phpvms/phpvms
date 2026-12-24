<?php

declare(strict_types=1);

use App\Filament\Pages\Finances;
use App\Filament\Widgets\Finances\FinanceTrendChart;
use App\Filament\Widgets\Finances\PilotBooksTable;
use App\Models\Airline;
use App\Models\Pirep;
use App\Models\User;
use App\Queries\PilotFinanceQuery;
use Carbon\Carbon;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Livewire\livewire;

/**
 * Zero is stored as NULL, the shape JournalService::post() writes for the missing side.
 */
function pilotTx(User $user, int $credit, int $debit, string $date = '2026-03-10', ?Pirep $pirep = null): void
{
    JournalTransactionsFactory::new()->create([
        'journal_id'     => $user->journal->id,
        'credit'         => $credit ?: null,
        'debit'          => $debit ?: null,
        'currency'       => 'USD',
        'post_date'      => $date,
        'ref_model_type' => $pirep instanceof Pirep ? Pirep::class : null,
        'ref_model_id'   => $pirep?->id,
    ]);
}

/**
 * @param  array<int, int>      $airlines
 * @return array<string, mixed>
 */
function pilotFilters(array $airlines = []): array
{
    return ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => $airlines]];
}

/**
 * Whether the response renders the given Livewire component. Mirrors Livewire's
 * own assertSeeLivewire() macro, which PHPStan cannot see.
 *
 * @param class-string $component
 */
function pilotPageRenders(TestResponse $response, string $component): bool
{
    $name = app('livewire.factory')->resolveComponentName($component);

    return str_contains((string) $response->getContent(), trim(htmlspecialchars(json_encode(['name' => $name], JSON_THROW_ON_ERROR)), '{}'));
}

/**
 * The row the pilot table renders for a pilot, with its aggregate columns.
 */
function pilotRecord(Testable $component, int|string $pilotId): User
{
    $table = $component->instance();
    assert($table instanceof PilotBooksTable);

    $record = $table->getTableRecords()->firstWhere('id', $pilotId);
    assert($record instanceof User);

    return $record;
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('lists every pilot with a journal, whatever their home airline', function (): void {
    $a = User::factory()->create(['airline_id' => Airline::factory()->create()->id]);
    $b = User::factory()->create(['airline_id' => Airline::factory()->create()->id]);

    livewire(PilotBooksTable::class, pilotFilters())
        ->assertCanSeeTableRecords([$a, $b]);
});

it('counts all movements in the period with no airline picked', function (): void {
    $pilot = User::factory()->create();
    pilotTx($pilot, 10000, 0, pirep: Pirep::factory()->create(['user_id' => $pilot->id]));
    pilotTx($pilot, 0, 2500);
    pilotTx($pilot, 99900, 0, '2026-04-02');

    $record = pilotRecord(Livewire::test(PilotBooksTable::class, pilotFilters())
        ->assertSee('$100.00')
        ->assertSee('$25.00')
        ->assertSee('$75.00'), $pilot->id);

    expect((int) $record->getAttribute('period_credits'))->toBe(10000)
        ->and((int) $record->getAttribute('period_debits'))->toBe(2500);
});

it('counts only PIREP pay for the picked airlines', function (): void {
    $airlineA = Airline::factory()->create();
    $airlineB = Airline::factory()->create();
    $pilot = User::factory()->create();

    pilotTx($pilot, 10000, 0, pirep: Pirep::factory()->create(['user_id' => $pilot->id, 'airline_id' => $airlineA->id]));
    pilotTx($pilot, 5000, 0, pirep: Pirep::factory()->create(['user_id' => $pilot->id, 'airline_id' => $airlineB->id]));
    pilotTx($pilot, 0, 2500);

    $record = pilotRecord(Livewire::test(PilotBooksTable::class, pilotFilters([$airlineA->id])), $pilot->id);

    expect((int) $record->getAttribute('period_credits'))->toBe(10000)
        ->and((int) $record->getAttribute('period_debits'))->toBe(0);
});

it('keeps the whole-account balance when an airline is picked', function (): void {
    $airlineA = Airline::factory()->create();
    $pilot = User::factory()->create();
    pilotTx($pilot, 10000, 0, pirep: Pirep::factory()->create(['user_id' => $pilot->id, 'airline_id' => $airlineA->id]));
    pilotTx($pilot, 5000, 0, '2026-01-05');

    $record = pilotRecord(Livewire::test(PilotBooksTable::class, pilotFilters([$airlineA->id])), $pilot->id);

    expect((int) $record->getAttribute('balance'))->toBe(15000);
});

it('lists pilots with no movement after those with movement', function (): void {
    $idle = User::factory()->create();
    $busy = User::factory()->create();
    pilotTx($busy, 100, 0);

    livewire(PilotBooksTable::class, pilotFilters())
        ->assertCanSeeTableRecords([$busy, $idle], inOrder: true);
});

it('lists a pilot who was only charged with those with movement', function (): void {
    $idle = User::factory()->create();
    $charged = User::factory()->create();
    pilotTx($charged, 0, 2500);

    livewire(PilotBooksTable::class, pilotFilters())
        ->assertCanSeeTableRecords([$charged, $idle], inOrder: true);
});

it('breaks ties on the pilot id, in the sort direction', function (): void {
    $first = User::factory()->create();
    $second = User::factory()->create();
    pilotTx($first, 1000, 0);
    pilotTx($second, 1000, 0);

    livewire(PilotBooksTable::class, pilotFilters())
        ->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->sortTable('period_credits', 'desc')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->sortTable('period_credits', 'asc')
        ->assertCanSeeTableRecords([$first, $second], inOrder: true);
});

it('finds a pilot by name', function (): void {
    $found = User::factory()->create(['name' => 'Zebulon Quimby']);
    $other = User::factory()->create(['name' => 'Ada Lovelace']);

    livewire(PilotBooksTable::class, pilotFilters())
        ->searchTable('Zebulon')
        ->assertCanSeeTableRecords([$found])
        ->assertCanNotSeeTableRecords([$other]);
});

it('renders empty when no pilot has a journal row in range and shows balances only', function (): void {
    $pilot = User::factory()->create();
    pilotTx($pilot, 7000, 0, '2025-01-05');

    $record = pilotRecord(Livewire::test(PilotBooksTable::class, pilotFilters())
        ->assertSee('$70.00'), $pilot->id);

    expect((int) $record->getAttribute('period_credits'))->toBe(0)
        ->and((int) $record->getAttribute('period_debits'))->toBe(0);
});

it('shows the pilot table on the pilots book only', function (): void {
    $pilots = $this->get(Finances::getUrl().'?book=pilots');
    $airline = $this->get(Finances::getUrl());

    expect(pilotPageRenders($pilots, PilotBooksTable::class))->toBeTrue()
        ->and(pilotPageRenders($pilots, FinanceTrendChart::class))->toBeFalse()
        ->and(pilotPageRenders($airline, PilotBooksTable::class))->toBeFalse();
});

it('sorts by net and by the period columns', function (): void {
    $low = User::factory()->create();
    $high = User::factory()->create();
    pilotTx($low, 1000, 900);
    pilotTx($high, 5000, 0);

    livewire(PilotBooksTable::class, pilotFilters())
        ->sortTable('period_net', 'desc')
        ->assertCanSeeTableRecords([$high, $low], inOrder: true)
        ->sortTable('period_debits', 'desc')
        ->assertCanSeeTableRecords([$low, $high], inOrder: true)
        ->sortTable('balance', 'asc')
        ->assertCanSeeTableRecords([$low, $high], inOrder: true);
});

it('lists and sums only the journals in the picked currency', function (): void {
    $usd = User::factory()->create();
    $eur = User::factory()->create();
    $eur->journal->update(['currency' => 'EUR']);
    pilotTx($usd, 10000, 0);
    JournalTransactionsFactory::new()->create([
        'journal_id' => $eur->journal->id,
        'credit'     => 7000,
        'currency'   => 'EUR',
        'post_date'  => '2026-03-10',
    ]);

    $query = new PilotFinanceQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'), [], 'EUR');
    $rows = $query->query()->get();

    expect($rows->pluck('id')->all())->toBe([$eur->id])
        ->and((int) $rows->first()?->getAttribute('period_credits'))->toBe(7000);

    livewire(PilotBooksTable::class, ['pageFilters' => [...pilotFilters()['pageFilters'], 'currency' => 'EUR']])
        ->assertCanSeeTableRecords([$eur])
        ->assertCanNotSeeTableRecords([$usd]);
});

it('lists the pilot journal currencies, the VA currency first', function (): void {
    User::factory()->create()->journal->update(['currency' => 'GBP']);
    User::factory()->create()->journal->update(['currency' => 'EUR']);
    User::factory()->create();
    Airline::factory()->create()->journal->update(['currency' => 'CHF']);

    expect(new PilotFinanceQuery(Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31'))->currencies())->toBe(['USD', 'EUR', 'GBP']);
});

it('keeps the pay of a deleted PIREP under an airline filter', function (): void {
    $pirep = Pirep::factory()->create();
    $pilot = $pirep->user;
    pilotTx($pilot, 40000, 0, pirep: $pirep);
    $pirep->delete();

    $record = pilotRecord(livewire(PilotBooksTable::class, pilotFilters([$pirep->airline_id])), $pilot->id);

    expect((int) $record->getAttribute('period_credits'))->toBe(40000);
});

it('does not add a row in another currency to the pilot total', function (): void {
    $pilot = User::factory()->create();
    pilotTx($pilot, 40000, 0);
    financeTx($pilot->journal, ['credit' => 100, 'currency' => 'EUR', 'post_date' => '2026-03-10']);

    $record = pilotRecord(livewire(PilotBooksTable::class, pilotFilters()), $pilot->id);

    expect((int) $record->getAttribute('period_credits'))->toBe(40000);
});
