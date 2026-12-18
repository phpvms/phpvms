<?php

declare(strict_types=1);

use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Filament\Widgets\Finances\FinanceProfitabilityTable;
use App\Filament\Widgets\Finances\FinanceTransactionsTable;
use App\Filament\Widgets\Finances\PilotBooksTable;
use App\Models\Airline;
use App\Models\User;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Contracts\HasTable;

use function Pest\Livewire\livewire;

/**
 * @return array<string, mixed>
 */
function moneyColumnFilters(): array
{
    return ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => []]];
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('sets every money column in tabular figures', function (string $widget, array $columns): void {
    $table = livewire($widget, moneyColumnFilters())->instance();
    assert($table instanceof HasTable);

    foreach ($columns as $name) {
        expect($table->getTable()->getColumn($name)?->getExtraAttributes())->toBe(['class' => 'fi-finance-money'], $name);
    }
})->with([
    'category table' => [FinanceCategoryTable::class, ['sum_credits', 'sum_debits', 'net']],
    'ledger'         => [FinanceTransactionsTable::class, ['credit', 'debit']],
    'profitability'  => [FinanceProfitabilityTable::class, ['sum_credits', 'sum_debits', 'net', 'net_per_flight']],
    'pilot books'    => [PilotBooksTable::class, ['balance', 'period_credits', 'period_debits', 'period_net']],
]);

it('sets the category drawer amounts in tabular figures', function (): void {
    JournalTransactionsFactory::new()->create([
        'journal_id'        => Airline::factory()->create()->journal->id,
        'debit'             => 10000,
        'credit'            => null,
        'currency'          => 'USD',
        'tags'              => 'fuel',
        'transaction_group' => 'Fuel: Jet A',
        'post_date'         => '2026-03-10',
    ]);

    livewire(FinanceCategoryTable::class, moneyColumnFilters())
        ->mountAction(TestAction::make(FinanceCategoryTable::DETAILS)->table('fuel|USD'))
        ->assertMountedActionModalSeeHtml('<td class="r fi-finance-money">');
});

it('renders the pilot ident in mono', function (): void {
    $pilot = User::factory()->create();

    livewire(PilotBooksTable::class, moneyColumnFilters())
        ->assertSeeHtml('<span class="id">'.e($pilot->ident).'</span>');
});
