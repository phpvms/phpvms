<?php

declare(strict_types=1);

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Pireps\PirepResource;
use App\Filament\Widgets\Finances\FinanceTransactionsTable;
use App\Models\Airline;
use App\Models\Expense;
use App\Models\JournalTransaction;
use App\Models\Pirep;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;

use function Pest\Livewire\livewire;

/**
 * @param array<string, mixed> $attributes
 */
function ledgerTx(Airline $airline, array $attributes = []): JournalTransaction
{
    return JournalTransactionsFactory::new()->create($attributes + [
        'journal_id' => $airline->journal->id,
        'credit'     => null,
        'debit'      => null,
        'currency'   => 'USD',
        'post_date'  => '2026-03-10',
    ]);
}

/**
 * @param  array<int, int|string> $airlines
 * @return array<string, mixed>
 */
function ledgerFilters(array $airlines = []): array
{
    return ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => $airlines]];
}

/**
 * Run the export action and read back the CSV it streamed.
 *
 * @return list<list<string|null>>
 */
function exportedCsvRows(Testable $component): array
{
    $content = base64_decode((string) $component->callAction(TestAction::make('exportCsv')->table())->__get('effects')['download']['content']);

    $rows = [];
    foreach (explode("\n", trim($content)) as $line) {
        $rows[] = str_getcsv($line, escape: '\\');
    }

    return $rows;
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $this->airline = Airline::factory()->create();
});

it('lists the transactions of the period for the selected airlines', function (): void {
    $other = Airline::factory()->create();
    $mine = ledgerTx($this->airline, ['debit' => 100]);
    $old = ledgerTx($this->airline, ['debit' => 100, 'post_date' => '2026-01-10']);
    $theirs = ledgerTx($other, ['debit' => 100]);

    livewire(FinanceTransactionsTable::class, ledgerFilters([$this->airline->id]))
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$old, $theirs]);
});

it('narrows to a category and group from a finance-filter event', function (): void {
    $kjfk = ledgerTx($this->airline, ['debit' => 100, 'tags' => 'airport', 'transaction_group' => 'Airport: KJFK']);
    $egll = ledgerTx($this->airline, ['debit' => 100, 'tags' => 'airport', 'transaction_group' => 'Airport: EGLL']);
    $fuel = ledgerTx($this->airline, ['debit' => 100, 'tags' => 'fuel', 'transaction_group' => 'Fuel: Jet A']);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertCanSeeTableRecords([$kjfk, $egll, $fuel])
        ->dispatch('finance-filter', category: 'airport_fees', group: 'Airport: KJFK')
        ->assertCanSeeTableRecords([$kjfk])
        ->assertCanNotSeeTableRecords([$egll, $fuel])
        ->dispatch('finance-filter', category: 'fuel', group: null)
        ->assertCanSeeTableRecords([$fuel])
        ->assertCanNotSeeTableRecords([$kjfk, $egll]);
});

it('links PIREP rows to the PIREP page', function (): void {
    $pirep = Pirep::factory()->create();
    ledgerTx($this->airline, [
        'debit'          => 100,
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => $pirep->id,
    ]);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertSeeHtml(PirepResource::getUrl('view', ['record' => $pirep->id]));
});

it('links expense rows to the expenses page', function (): void {
    $expense = Expense::factory()->create();
    ledgerTx($this->airline, [
        'debit'          => 100,
        'ref_model_type' => Expense::class,
        'ref_model_id'   => $expense->id,
    ]);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertSeeHtml(ExpenseResource::getUrl('index'));
});

it('shows the memo without a link when the source was deleted', function (): void {
    ledgerTx($this->airline, [
        'debit'          => 100,
        'memo'           => 'Landing fee for a vanished flight',
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => 'does-not-exist',
    ]);
    ledgerTx($this->airline, [
        'debit'          => 100,
        'memo'           => 'Rent for a vanished expense',
        'ref_model_type' => Expense::class,
        'ref_model_id'   => '999999',
    ]);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertSee('Landing fee for a vanished flight')
        ->assertSee('Rent for a vanished expense')
        ->assertDontSeeHtml(PirepResource::getUrl('view', ['record' => 'does-not-exist']))
        ->assertDontSeeHtml(ExpenseResource::getUrl('index'));
});

it('exports the filtered rows to CSV', function (): void {
    ledgerTx($this->airline, ['credit' => 1234, 'tags' => 'fare', 'memo' => 'Fare row']);
    ledgerTx($this->airline, ['debit' => 5000, 'tags' => 'fuel', 'memo' => 'Fuel row']);

    $component = livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->dispatch('finance-filter', category: 'fares', group: null);

    $rows = exportedCsvRows($component);

    expect($rows)->toHaveCount(2)
        ->and($rows[1][2])->toBe('Fares')
        ->and($rows[1][4])->toBe('Fare row')
        ->and($rows[1][5])->toBe('12.34')
        ->and($rows[1][6])->toBe('0.00')
        ->and($rows[1][7])->toBe('USD');
});

it('exports per-row currency without converting', function (): void {
    ledgerTx($this->airline, ['credit' => 1234, 'memo' => 'Dollars']);
    ledgerTx($this->airline, ['credit' => 999, 'currency' => 'EUR', 'memo' => 'Euros']);

    $rows = exportedCsvRows(livewire(FinanceTransactionsTable::class, ledgerFilters()));
    $byMemo = collect($rows)->skip(1)->keyBy(fn (array $row): ?string => $row[4]);

    expect($rows)->toHaveCount(3)
        ->and($byMemo['Dollars'][5])->toBe('12.34')
        ->and($byMemo['Dollars'][7])->toBe('USD')
        ->and($byMemo['Euros'][5])->toBe('9.99')
        ->and($byMemo['Euros'][7])->toBe('EUR');
});

// The padded value stands in for postgres reading back a `char(5)` column.
it('exports the bare currency code when the column comes back blank-padded', function (): void {
    ledgerTx($this->airline, ['credit' => 1234, 'currency' => 'USD  ', 'memo' => 'Dollars']);

    $rows = exportedCsvRows(livewire(FinanceTransactionsTable::class, ledgerFilters()));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][5])->toBe('12.34')
        ->and($rows[1][7])->toBe('USD');
});

it('lists and exports only the currency the page picked', function (): void {
    $dollars = ledgerTx($this->airline, ['credit' => 1234, 'memo' => 'Dollars']);
    $euros = ledgerTx($this->airline, ['credit' => 999, 'currency' => 'EUR', 'memo' => 'Euros']);

    $component = livewire(FinanceTransactionsTable::class, ['pageFilters' => [...ledgerFilters()['pageFilters'], 'currency' => 'EUR']])
        ->assertCanSeeTableRecords([$euros])
        ->assertCanNotSeeTableRecords([$dollars])
        ->assertTableColumnHidden('currency');

    $rows = exportedCsvRows($component);

    expect($rows)->toHaveCount(2)
        ->and($rows[1][4])->toBe('Euros')
        ->and($rows[1][7])->toBe('EUR');
});

it('shows the currency column on mixed-currency ledgers', function (): void {
    ledgerTx($this->airline, ['credit' => 100, 'currency' => 'USD', 'memo' => 'Dollars']);
    ledgerTx($this->airline, ['credit' => 100, 'currency' => 'CAD', 'memo' => 'Loonies']);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertTableColumnVisible('currency')
        ->assertSee('USD')
        ->assertSee('CAD');
});

it('hides the currency column with a single currency', function (): void {
    ledgerTx($this->airline, ['credit' => 100]);

    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertTableColumnHidden('currency');
});

it('renders empty when there are no transactions', function (): void {
    livewire(FinanceTransactionsTable::class, ledgerFilters())
        ->assertCountTableRecords(0)
        ->assertSuccessful();
});

it('escapes spreadsheet formulas in the CSV and leaves negative amounts as numbers', function (): void {
    ledgerTx($this->airline, ['debit' => -500, 'memo' => '=1+1']);

    $rows = exportedCsvRows(livewire(FinanceTransactionsTable::class, ledgerFilters()));

    expect($rows[1][4])->toBe("'=1+1")
        ->and($rows[1][6])->toBe('-5.00');
});
