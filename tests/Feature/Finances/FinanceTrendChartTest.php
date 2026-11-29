<?php

declare(strict_types=1);

use App\Filament\Pages\Finances;
use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Filament\Widgets\Finances\FinanceProfitabilityTable;
use App\Filament\Widgets\Finances\FinanceTransactionsTable;
use App\Filament\Widgets\Finances\FinanceTrendChart;
use App\Filament\Widgets\Finances\PilotBooksTable;
use App\Models\Airline;
use App\Models\Journal;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

/**
 * @param array<string, mixed> $attributes
 */
function trendTx(Journal $journal, array $attributes = []): void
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
 * @return array<string, mixed>
 */
function trendPayload(string $start, string $end, ?string $currency = null): array
{
    $component = Livewire::test(FinanceTrendChart::class, ['pageFilters' => array_filter([
        'start_date' => $start,
        'end_date'   => $end,
        'airlines'   => [],
        'currency'   => $currency,
    ], fn (mixed $value): bool => $value !== null)]);

    $chart = $component->instance();
    assert($chart instanceof FinanceTrendChart);

    return json_decode((string) $chart->render()->getData()['json'], true);
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $this->airline = Airline::factory()->create();
});

it('hands the chart a base-currency payload in major units', function (): void {
    trendTx($this->airline->journal, ['credit' => 100050, 'debit' => 40025, 'post_date' => '2026-03-10']);
    trendTx($this->airline->journal, ['credit' => 20000, 'post_date' => '2026-04-05']);

    $payload = trendPayload('2026-03-01', '2026-06-30');

    expect($payload)->toMatchArray([
        'labels'   => ['Mar 2026', 'Apr 2026', 'May 2026', 'Jun 2026'],
        'revenue'  => [1000.5, 200, 0, 0],
        'costs'    => [400.25, 0, 0, 0],
        'net'      => [600.25, 200, 0, 0],
        'currency' => 'USD',
        'note'     => null,
        'legend'   => ['revenue' => 'Revenue', 'costs' => 'Expenses', 'net' => 'Net'],
    ]);
});

it('notes other currencies without adding them in', function (): void {
    trendTx($this->airline->journal, ['credit' => 10000, 'post_date' => '2026-03-10']);
    trendTx($this->airline->journal, ['credit' => 99999, 'currency' => 'EUR', 'post_date' => '2026-03-10']);

    $payload = trendPayload('2026-03-01', '2026-06-30');

    expect($payload['revenue'])->toBe([100, 0, 0, 0])
        ->and($payload['note'])->toBe('+ 1 other currency');
});

it('plots the currency the page picked', function (): void {
    trendTx($this->airline->journal, ['credit' => 10000, 'post_date' => '2026-03-10']);
    trendTx($this->airline->journal, ['credit' => 99900, 'currency' => 'EUR', 'post_date' => '2026-03-10']);

    $payload = trendPayload('2026-03-01', '2026-06-30', 'EUR');

    expect($payload['currency'])->toBe('EUR')
        ->and($payload['revenue'])->toBe([999, 0, 0, 0])
        ->and($payload['note'])->toBeNull();
});

it('converts with the currency subunit, not a fixed 100', function (): void {
    setting_save('units.currency', 'JPY');
    trendTx($this->airline->journal, ['credit' => 5000, 'debit' => 1200, 'currency' => 'JPY', 'post_date' => '2026-03-10']);

    $payload = trendPayload('2026-03-01', '2026-06-30');

    expect($payload['currency'])->toBe('JPY')
        ->and($payload['revenue'])->toBe([5000, 0, 0, 0])
        ->and($payload['costs'])->toBe([1200, 0, 0, 0])
        ->and($payload['net'])->toBe([3800, 0, 0, 0]);
});

it('sends empty series when there are no rows', function (): void {
    $payload = trendPayload('2026-03-01', '2026-06-30');

    expect($payload['revenue'])->each->toBe(0)
        ->and($payload['costs'])->each->toBe(0)
        ->and($payload['net'])->each->toBe(0)
        ->and($payload['note'])->toBeNull();
});

it('is listed on the airline book only', function (): void {
    $page = Livewire::test(Finances::class);
    $instance = function () use ($page): Finances {
        $finances = $page->instance();
        assert($finances instanceof Finances);

        return $finances;
    };

    expect($instance()->getWidgets())->toBe([FinanceTrendChart::class, FinanceCategoryTable::class, FinanceTransactionsTable::class, FinanceProfitabilityTable::class]);

    $page->call('setBook', Finances::BOOK_PILOTS);

    expect($instance()->getWidgets())->toBe([PilotBooksTable::class]);
});
