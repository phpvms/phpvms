<?php

declare(strict_types=1);

use App\Enums\FinanceCategory;
use App\Models\JournalTransaction;
use Database\Factories\JournalTransactionsFactory;

/**
 * Resolve the category the SQL CASE assigns to a transaction.
 */
function financeCategoryOf(?string $tags, ?string $group = 'whatever'): FinanceCategory
{
    $tx = JournalTransactionsFactory::new()->create(['tags' => $tags, 'transaction_group' => $group]);

    $category = JournalTransaction::query()
        ->whereKey($tx->id)
        ->selectRaw(FinanceCategory::sqlCase().' as category')
        ->value('category');

    return FinanceCategory::fromRow($category);
}

it('maps every known tag to its category', function (string $tag, FinanceCategory $expected): void {
    expect(financeCategoryOf($tag))->toBe($expected);
})->with([
    ['fare', FinanceCategory::Fares], ['additional-sales', FinanceCategory::Ancillary],
    ['fuel', FinanceCategory::Fuel], ['pilot_pay', FinanceCategory::PilotPay],
    ['ground_handling', FinanceCategory::GroundHandling], ['airport', FinanceCategory::AirportFees],
    ['subfleet', FinanceCategory::Fleet], ['aircraft', FinanceCategory::Fleet],
    ['expense', FinanceCategory::Expenses], ['expenses_daily', FinanceCategory::Expenses],
    ['expenses_monthly', FinanceCategory::Expenses], ['something_else', FinanceCategory::Other],
]);

it('matches a tag anywhere in a comma-joined list', function (): void {
    expect(financeCategoryOf('foo,fuel'))->toBe(FinanceCategory::Fuel);
});

it('does not match a tag that only contains another tag', function (): void {
    expect(financeCategoryOf('refuel'))->toBe(FinanceCategory::Other);
});

it('falls back to legacy group names for untagged rows', function (): void {
    expect(financeCategoryOf(null, 'Pilot Pay'))->toBe(FinanceCategory::PilotPay)
        ->and(financeCategoryOf(null, 'Fuel'))->toBe(FinanceCategory::Fuel);
});

it('puts untagged unknown groups under Other', function (): void {
    expect(financeCategoryOf(null, 'Misc'))->toBe(FinanceCategory::Other);
});

it('accepts qualified column names when joined to journals', function (): void {
    $tx = JournalTransactionsFactory::new()->create(['tags' => 'fuel']);

    $category = JournalTransaction::query()
        ->join('journals', 'journals.id', '=', 'journal_transactions.journal_id')
        ->where('journal_transactions.id', $tx->id)
        ->selectRaw(FinanceCategory::sqlCase('journal_transactions.tags', 'journal_transactions.transaction_group').' as category')
        ->value('category');

    expect(FinanceCategory::fromRow($category))->toBe(FinanceCategory::Fuel);
});

it('falls back to Other for unknown or null values', function (): void {
    expect(FinanceCategory::fromRow(null))->toBe(FinanceCategory::Other)
        ->and(FinanceCategory::fromRow('nope'))->toBe(FinanceCategory::Other);
});

it('has a label and icon for every case', function (): void {
    foreach (FinanceCategory::cases() as $case) {
        expect($case->getLabel())->not->toStartWith('filament.finances')
            ->and($case->getIcon())->toStartWith('phosphor-');
    }
});
