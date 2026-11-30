<?php

declare(strict_types=1);

use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Models\Airline;
use App\Models\JournalTransaction;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Livewire\Features\SupportTesting\Testable;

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

/**
 * The widget, its table and the first row, so a test can mount an action the
 * way the browser does (with the record key built from `getKey()`).
 *
 * @return array{0: Testable, 1: Table, 2: JournalTransaction}
 */
function categoryTableRow(string $category = 'airport_fees'): array
{
    $component = livewire(FinanceCategoryTable::class, categoryFilters());
    $widget = $component->instance();
    assert($widget instanceof FinanceCategoryTable);
    $table = $widget->getTable();
    $row = $table->getRecords()->first(fn (JournalTransaction $row): bool => $row->getAttribute('category') === $category);
    assert($row instanceof JournalTransaction);

    return [$component, $table, $row];
}

it('opens the category drawer when a row is clicked', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    [, $table, $row] = categoryTableRow('fuel');

    expect($table->getRecordAction($row))->toBe(FinanceCategoryTable::DETAILS);
});

it('offers the drawer as one arrow button, not a one-item menu', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    [, $table] = categoryTableRow('fuel');

    $actions = $table->getRecordActions();

    expect($actions)->toHaveCount(1)
        ->and($actions[0])->toBeInstanceOf(Action::class)
        ->and($actions[0]->getName())->toBe(FinanceCategoryTable::DETAILS)
        ->and($actions[0]->isIconButton())->toBeTrue();
});

it('opens the drawer wide enough for the lines table', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    [, $table] = categoryTableRow('fuel');

    expect($table->getAction(FinanceCategoryTable::DETAILS)->getModalWidth())
        ->toBe(Width::TwoExtraLarge);
});

/**
 * The padded value stands in for postgres reading back a `char(5)` column. The
 * drawer's line list is not asserted: postgres and MySQL compare `char` values
 * ignoring trailing blanks, but SQLite compares the padded string literally.
 */
it('opens the drawer when the currency comes back blank-padded, as postgres reads char(5)', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel', 'currency' => 'USD  ']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->mountAction(TestAction::make(FinanceCategoryTable::DETAILS)->table('fuel|USD'))
        ->assertMountedActionModalSee('$100.00');
});

it('drops the old row filter and lines actions', function (string $actionName): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    [, $table] = categoryTableRow('fuel');

    expect($table->getAction($actionName))->toBeNull();
})->with(['lines', 'filter']);

it('shows the category totals and its lines in the branded drawer, in the row currency only', function (): void {
    categoryTx($this->airline, ['credit' => 2000, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);
    categoryTx($this->airline, ['debit' => 5000, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);
    categoryTx($this->airline, ['debit' => 7000, 'tags' => 'airport', 'transaction_group' => 'Airport: LFPG', 'currency' => 'EUR']);
    categoryTx($this->airline, ['debit' => 9000, 'tags' => 'fuel', 'transaction_group' => 'Fuel: Jet A']);

    [$component, $table, $row] = categoryTableRow();

    $component
        ->call('mountAction', FinanceCategoryTable::DETAILS, [], $table->getAction(FinanceCategoryTable::DETAILS)->record($row)->getContext() + ['table' => true])
        ->assertHasNoErrors()
        ->assertMountedActionModalSee([
            'Airport fees',
            '1 Mar 2026 – 31 Mar 2026 · USD',
            '$20.00',
            '$150.00',
            '-$130.00',
            'Airport: KJFK',
            'Airport: EGLL',
            '66.7%',
            '33.3%',
            'Show in transactions',
            'Close',
        ])
        ->assertMountedActionModalDontSee(['Airport: LFPG', 'Fuel: Jet A'])
        ->assertMountedActionModalSeeHtml('class="finance-drawer-totals"');

    expect($table->getAction(FinanceCategoryTable::DETAILS)->getExtraModalWindowAttributeBag()->get('class'))
        ->toContain('drawer-branded');
});

it('narrows the ledger to the category from the drawer footer', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'fuel']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->callAction(TestAction::make(FinanceCategoryTable::DETAILS)->table('fuel|USD'))
        ->assertHasNoActionErrors()
        ->assertDispatched('finance-filter', category: 'fuel', group: null);
});

it('narrows the ledger to one line of the drawer', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->mountAction(TestAction::make(FinanceCategoryTable::DETAILS)->table('airport_fees|USD'))
        ->call('filterToGroup', 'airport_fees', 'Airport: KJFK')
        ->assertDispatched('finance-filter', category: 'airport_fees', group: 'Airport: KJFK');
});

it('shows a line without a group as plain text, not a ledger filter', function (): void {
    categoryTx($this->airline, ['debit' => 10000, 'tags' => 'airport', 'transaction_group' => null]);
    categoryTx($this->airline, ['debit' => 5000, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);

    livewire(FinanceCategoryTable::class, categoryFilters())
        ->mountAction(TestAction::make(FinanceCategoryTable::DETAILS)->table('airport_fees|USD'))
        ->assertMountedActionModalSeeHtml("filterToGroup('airport_fees', 'Airport: EGLL')")
        ->assertMountedActionModalDontSeeHtml("filterToGroup('airport_fees', null)");
});

/**
 * The browser mounts row actions with the key the action builds from
 * `$record->getKey()`, not with `getTableRecordKey()` as TestAction does. A
 * grouped row without a key mounted its action with no record and threw.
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
})->with([FinanceCategoryTable::DETAILS]);

it('renders empty when there are no transactions', function (): void {
    livewire(FinanceCategoryTable::class, categoryFilters())
        ->assertSuccessful();
});
