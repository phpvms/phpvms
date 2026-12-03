<?php

declare(strict_types=1);

use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Filament\Widgets\Finances\FinanceProfitabilityTable;
use App\Filament\Widgets\Finances\FinanceTransactionsTable;
use App\Models\Airline;
use App\Models\Pirep;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('scans the period totals once per render', function (string $widget): void {
    $pirep = Pirep::factory()->create();
    foreach (['USD', 'EUR'] as $currency) {
        JournalTransactionsFactory::new()->create([
            'journal_id'     => Airline::find($pirep->airline_id)->journal->id,
            'credit'         => 1000,
            'debit'          => null,
            'currency'       => $currency,
            'tags'           => 'fare',
            'post_date'      => '2026-03-10',
            'ref_model_type' => Pirep::class,
            'ref_model_id'   => $pirep->id,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test($widget, ['pageFilters' => ['start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'airlines' => []]])
        ->assertTableColumnVisible('currency');
    $totalsScans = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'aggregate_count'));

    expect($totalsScans)->toHaveCount(1);
})->with([
    FinanceCategoryTable::class,
    FinanceTransactionsTable::class,
    FinanceProfitabilityTable::class,
]);
