<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Filament\Concerns\AuthorizesAccess;
use App\Filament\Pages\Reports\BaseReportPage;
use App\Filament\Widgets\Finances\BalanceStatWidget;
use App\Filament\Widgets\Finances\CostsStatWidget;
use App\Filament\Widgets\Finances\FinanceCategoryTable;
use App\Filament\Widgets\Finances\FinanceProfitabilityTable;
use App\Filament\Widgets\Finances\FinanceTransactionsTable;
use App\Filament\Widgets\Finances\FinanceTrendChart;
use App\Filament\Widgets\Finances\MarginStatWidget;
use App\Filament\Widgets\Finances\NetStatWidget;
use App\Filament\Widgets\Finances\PilotBooksTable;
use App\Filament\Widgets\Finances\RevenueStatWidget;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Widgets\Widget;
use Livewire\Attributes\Url;
use Override;
use UnitEnum;

/**
 * Finances on the Reports layout: the shared period + airline filters in the
 * header, a book switcher (airline books / pilots' books) under it, and the
 * widgets of the active book below.
 *
 * It keeps its own session key and defaults to year to date, so browsing the
 * reports does not change what the books show.
 */
class Finances extends BaseReportPage
{
    use AuthorizesAccess;

    public const string BOOK_AIRLINE = 'airline';

    public const string BOOK_PILOTS = 'pilots';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Finance;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::ChartBarLight;

    #[Url]
    public string $period = 'ytd';

    /**
     * Which book is open: `airline` or `pilots`. Anything else is the airline book.
     */
    #[Url]
    public string $book = self::BOOK_AIRLINE;

    #[Override]
    public static function getNavigationLabel(): string
    {
        return __('common.finances');
    }

    #[Override]
    public function getTitle(): string
    {
        return __('common.finances');
    }

    /**
     * Hooks the header's reserved strip for the banner book tabs in theme.css.
     *
     * @return array<string>
     */
    #[Override]
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'fi-finances-page'];
    }

    public function setBook(string $book): void
    {
        $this->book = $book;

        $this->refreshFilters();
    }

    /**
     * The widgets under the stat strip for the open book.
     *
     * @return array<int, class-string<Widget>>
     */
    public function getWidgets(): array
    {
        if ($this->book !== self::BOOK_AIRLINE) {
            return [PilotBooksTable::class];
        }

        return [
            FinanceTrendChart::class,
            FinanceCategoryTable::class,
            FinanceTransactionsTable::class,
            FinanceProfitabilityTable::class,
        ];
    }

    /**
     * The headline cards, shown on the airline book only.
     *
     * @return array<int, class-string<Widget>>
     */
    public function getStatWidgets(): array
    {
        if ($this->book !== self::BOOK_AIRLINE) {
            return [];
        }

        return [
            RevenueStatWidget::class,
            CostsStatWidget::class,
            NetStatWidget::class,
            MarginStatWidget::class,
            BalanceStatWidget::class,
        ];
    }

    #[Override]
    public function getWidgetsContentComponent(): Component
    {
        return Grid::make(1)
            ->columnSpanFull()
            ->schema([
                Grid::make(5)
                    ->columnSpanFull()
                    ->schema($this->getWidgetsSchemaComponents($this->getStatWidgets())),
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema($this->getWidgetsSchemaComponents($this->getWidgets())),
            ]);
    }

    #[Override]
    protected function filterSessionKey(): string
    {
        return 'finances_filters';
    }

    #[Override]
    protected function headerView(): string
    {
        return 'filament.finances.partials.header';
    }

    #[Override]
    protected function refreshFilters(): void
    {
        if (!in_array($this->book, [self::BOOK_AIRLINE, self::BOOK_PILOTS], true)) {
            $this->book = self::BOOK_AIRLINE;
        }

        parent::refreshFilters();
    }
}
