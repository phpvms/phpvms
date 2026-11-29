<?php

declare(strict_types=1);

use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Models\Airline;
use App\Models\JournalTransaction;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

/**
 * @param array<string, mixed> $attributes
 */
function categoryTx(Airline $airline, array $attributes = []): void
{
    JournalTransactionsFactory::new()->create($attributes + [
        'journal_id' => $airline->journal->id,
        'credit'     => null,
        'debit'      => null,
        'currency'   => 'USD',
        'post_date'  => '2026-03-10',
    ]);
}

/**
 * @return array<string, mixed>
 */
function categoryFilters(): array
{
    return ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => []]];
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $this->airline = Airline::factory()->create();
});

it('lists one row per category with credit, debit and net', function (): void {
    categoryTx($this->airline, ['credit' => 100000, 'tags' => 'fare']);
    categoryTx($this->airline, ['debit' => 25000, 'tags' => 'fuel']);
    categoryTx($this->airline, ['debit' => 15000, 'tags' => 'fuel']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->assertCanSeeTableRecords(['fares|USD', 'fuel|USD'])
        ->assertSee('$1,000.00')
        ->assertSee('$400.00')
        ->assertSee('100.0%');
});

it('splits rows per currency when several currencies exist', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);
    categoryTx($this->airline, ['debit' => 7000, 'tags' => 'fuel', 'currency' => 'EUR']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->assertCanSeeTableRecords(['fuel|USD', 'fuel|EUR'])
        ->assertTableColumnVisible('currency');
});

it('lists only the currency the page picked, without a currency column', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);
    categoryTx($this->airline, ['debit' => 7000, 'tags' => 'fuel', 'currency' => 'EUR']);

    livewire(FinanceCategoryTable::class, ['pageFilters' => [...categoryFilters()['pageFilters'], 'currency' => 'EUR']])
        ->assertCanSeeTableRecords(['fuel|EUR'])
        ->assertCanNotSeeTableRecords(['fuel|USD'])
        ->assertTableColumnHidden('currency');
});

it('hides the currency column when there is only one currency', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->assertTableColumnHidden('currency');
});

it('dispatches finance-filter when a category row is clicked', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->callAction(TestAction::make('filter')->table('fuel|USD'))
        ->assertDispatched('finance-filter', category: 'fuel', group: null);
});

it('shows the groups of a category in the lines modal', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);
    categoryTx($this->airline, ['debit' => 5000, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);
    categoryTx($this->airline, ['debit' => 9000, 'tags' => 'fuel', 'transaction_group' => 'Fuel: Jet A']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->mountAction(TestAction::make('lines')->table('airport_fees|USD'))
        ->assertMountedActionModalSee('Airport: KJFK')
        ->assertMountedActionModalSee('Airport: EGLL')
        ->assertMountedActionModalDontSee('Fuel: Jet A')
        ->call('filterToGroup', 'airport_fees', 'Airport: KJFK')
        ->assertDispatched('finance-filter', category: 'airport_fees', group: 'Airport: KJFK');
});

it('shows a line without a group as plain text, not a ledger filter', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'airport', 'transaction_group' => null]);
    categoryTx($this->airline, ['debit' => 5000, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->mountAction(TestAction::make('lines')->table('airport_fees|USD'))
        ->assertMountedActionModalSeeHtml("filterToGroup('airport_fees', 'Airport: EGLL')")
        ->assertMountedActionModalDontSeeHtml("filterToGroup('airport_fees', null)");
});

/**
 * The browser mounts row actions with the key the action builds from
 * `$record->getKey()`, not with `getTableRecordKey()` as TestAction does. A
 * grouped row without a key mounted "Lines" with no record and threw.
 */
it('gives row actions a record key the browser can send back', function (string $actionName): void {
    categoryTx($this->airline, ['debit' => 300, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);

    $component = livewire(FinanceCategoryTable::class, categoryFilters());
    $widget = $component->instance();
    assert($widget instanceof FinanceCategoryTable);
    $table = $widget->getTable();
    $row = $table->getRecords()->first();
    assert($row instanceof JournalTransaction);

    $context = $table->getAction($actionName)->record($row)->getContext();

    expect($context['recordKey'] ?? null)->toBe('airport_fees|USD');

    $component->call('mountAction', $actionName, [], $context + ['table' => true])
        ->assertHasNoErrors();
})->with(['lines', 'filter']);

it('renders empty when there are no transactions', function (): void {
    livewire(FinanceCategoryTable::class, categoryFilters())
        ->assertSuccessful();
});
