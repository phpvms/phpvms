<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\Finances\BalanceStatWidget;
use App\Filament\Widgets\Finances\CostsStatWidget;
use App\Filament\Widgets\Finances\MarginStatWidget;
use App\Filament\Widgets\Finances\NetStatWidget;
use App\Filament\Widgets\Finances\RevenueStatWidget;
use App\Models\Airline;
use App\Models\Journal;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;

use function Pest\Livewire\livewire;

/**
 * @param array<string, mixed> $attributes
 */
function statTx(Journal $journal, array $attributes = []): void
{
    JournalTransactionsFactory::new()->create($attributes + [
        'journal_id' => $journal->id,
        'credit'     => null,
        'debit'      => null,
        'currency'   => 'USD',
        'post_date'  => now()->toDateString(),
    ]);
}

/**
 * @return array{pageFilters: array{start_date: string, end_date: string, airlines: array<int, string>}}
 */
function statFilters(int $days = 10): array
{
    return ['pageFilters' => [
        'start_date' => now()->subDays($days - 1)->toDateString(),
        'end_date'   => now()->toDateString(),
        'airlines'   => [],
    ]];
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $this->airline = Airline::factory()->create();
});

it('shows revenue, costs, net and margin for the period', function (): void {
    statTx($this->airline->journal, ['credit' => 100000, 'debit' => 40000]);

    livewire(RevenueStatWidget::class, statFilters())->assertSee('$1,000.00');
    livewire(CostsStatWidget::class, statFilters())->assertSee('$400.00');
    livewire(NetStatWidget::class, statFilters())->assertSee('$600.00');
    livewire(MarginStatWidget::class, statFilters())->assertSee('60%');
});

it('compares against the previous period', function (): void {
    statTx($this->airline->journal, ['credit' => 100000]);
    statTx($this->airline->journal, ['credit' => 50000, 'post_date' => now()->subDays(12)->toDateString()]);

    livewire(RevenueStatWidget::class, statFilters())->assertSee('▲ 100% vs previous period');
});

it('shows a dash instead of a delta when the previous period is empty', function (): void {
    statTx($this->airline->journal, ['credit' => 100000]);

    livewire(RevenueStatWidget::class, statFilters())
        ->assertDontSee('vs previous period')
        ->assertSee('—');
});

it('compares margin with the previous period in points', function (): void {
    statTx($this->airline->journal, ['credit' => 100000, 'debit' => 40000]);
    statTx($this->airline->journal, ['credit' => 100000, 'debit' => 80000, 'post_date' => now()->subDays(12)->toDateString()]);

    livewire(MarginStatWidget::class, statFilters())->assertSee('60%')->assertSee('▲ 40 pts vs previous period');
});

it('shows a dash for the margin change when the previous period had no revenue', function (): void {
    statTx($this->airline->journal, ['credit' => 100000, 'debit' => 40000]);

    livewire(MarginStatWidget::class, statFilters())->assertSee('60%')->assertDontSee('pts');
});

it('offers the revenue, costs, net and balance cards to the dashboard but not margin', function (): void {
    foreach ([RevenueStatWidget::class, CostsStatWidget::class, NetStatWidget::class, BalanceStatWidget::class] as $widget) {
        expect($widget::availableForDashboard())->toContain(Dashboard::class)
            ->and($widget::canView())->toBeTrue();
    }

    expect(MarginStatWidget::availableForDashboard())->not->toContain(Dashboard::class);
});

it('shows a dash for margin when there is no revenue', function (): void {
    statTx($this->airline->journal, ['debit' => 5000]);

    livewire(MarginStatWidget::class, statFilters())->assertSee('—')->assertDontSee('%');
});

it('shows the base currency and notes other currencies', function (): void {
    statTx($this->airline->journal, ['credit' => 100000]);
    statTx($this->airline->journal, ['credit' => 99900, 'currency' => 'EUR']);

    livewire(RevenueStatWidget::class, statFilters())
        ->assertSee('$1,000.00')
        ->assertSee('+ 1 other currency')
        ->assertDontSee('1,999');
});

it('shows the currency the page picked, without an other-currencies note', function (): void {
    statTx($this->airline->journal, ['credit' => 100000]);
    statTx($this->airline->journal, ['credit' => 99900, 'currency' => 'EUR']);

    $filters = statFilters();
    $filters['pageFilters']['currency'] = 'EUR';

    livewire(RevenueStatWidget::class, $filters)
        ->assertSee(money(99900, 'EUR')->format())
        ->assertDontSee('$1,000.00')
        ->assertDontSee('other currenc');
});

it('shows zeros when there are no transactions', function (): void {
    livewire(RevenueStatWidget::class, statFilters())->assertSee('$0.00');
    livewire(CostsStatWidget::class, statFilters())->assertSee('$0.00');
    livewire(NetStatWidget::class, statFilters())->assertSee('$0.00');
    livewire(MarginStatWidget::class, statFilters())->assertSee('—');
    livewire(BalanceStatWidget::class, statFilters())->assertSee('$0.00');
});

/**
 * After a VA changes currency its old rows stay in the old currency while
 * every account moves on, so the picker can offer a currency no account
 * holds. $0.00 would read as "the account is empty"; say there is none.
 */
it('says no account holds the picked currency instead of showing a zero balance', function (): void {
    statTx($this->airline->journal, ['credit' => 70000]);
    statTx($this->airline->journal, ['credit' => 5000, 'currency' => 'EUR']);

    $filters = statFilters();
    $filters['pageFilters']['currency'] = 'EUR';

    livewire(BalanceStatWidget::class, $filters)
        ->assertSee('—')
        ->assertSee('No EUR account')
        ->assertDontSee('€0.00')
        ->assertDontSee('Current balance');
});

it('shows the real balance when an account holds the picked currency', function (): void {
    statTx($this->airline->journal, ['credit' => 70000]);

    $filters = statFilters();
    $filters['pageFilters']['currency'] = 'USD';

    livewire(BalanceStatWidget::class, $filters)
        ->assertSee('$700.00')
        ->assertSee('Current balance');
});

it('shows the current balance regardless of period', function (): void {
    statTx($this->airline->journal, ['credit' => 70000, 'post_date' => now()->subYears(2)->toDateString()]);

    livewire(BalanceStatWidget::class, statFilters())
        ->assertSee('$700.00')
        ->assertSee('Current balance');
});
