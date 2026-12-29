<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Features\AdminTabs\AdminTab;
use App\Features\AdminTabs\AdminTabs;
use App\Features\AdminTabs\Livewire\AddonTabPanel;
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
use App\Queries\FinanceReportQuery;
use App\Queries\PilotFinanceQuery;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Widgets\Widget;
use Livewire\Attributes\Url;
use Override;
use UnitEnum;

/**
 * Finances on the Reports layout: the shared period + airline filters in the
 * header, a book switcher (airline books / pilots' books) under it, and the
 * widgets of the active book below.
 *
 * Every widget shows one currency, handed over as `currency` in the filter
 * set. Money is never converted: when the books hold several currencies the
 * header offers a currency picker, which starts on the VA currency.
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
     * Which book is open: `airline`, `pilots` or an addon tab's key. Anything
     * else is the airline book.
     */
    #[Url]
    public string $book = self::BOOK_AIRLINE;

    /**
     * The picked currency. Null, or one the books do not hold, falls back as
     * {@see resolveCurrency()} describes.
     */
    #[Url]
    public ?string $currency = null;

    /**
     * The currencies on offer, keyed by the scope they were listed for. Private,
     * so Livewire never persists it: it lives for one request (no static or
     * container state under Octane).
     *
     * @var array{scope: string, currencies: list<string>}|null
     */
    private ?array $currencyOptions = null;

    /** @var array<string, AdminTab>|null */
    private ?array $addonBooks = null;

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

    /**
     * Addon tabs (`FilterAdminPageTabs`), shown after the two books.
     *
     * @return array<string, AdminTab>
     */
    public function getAddonBooks(): array
    {
        return $this->addonBooks ??= array_diff_key(AdminTabs::for(static::class), [self::BOOK_AIRLINE => true, self::BOOK_PILOTS => true]);
    }

    public function setBook(string $book): void
    {
        $this->book = $book;

        $this->refreshFilters();
    }

    public function setCurrency(string $code): void
    {
        $this->currency = $code;

        $this->refreshFilters();
    }

    /**
     * The currencies the open book holds, the VA currency first and the rest
     * alphabetically: the airline book's rows in the period and airlines, or
     * the currencies of the pilots' journals.
     *
     * @return list<string>
     */
    public function getCurrencyOptions(): array
    {
        [$start, $end] = $this->resolveRange();
        $scope = serialize([$this->book, $start->toDateString(), $end->toDateString(), $this->airlines]);

        if ($this->currencyOptions === null || $this->currencyOptions['scope'] !== $scope) {
            $currencies = $this->book === self::BOOK_PILOTS
                ? new PilotFinanceQuery($start, $end, $this->airlines)->currencies()
                : new FinanceReportQuery($start, $end, $this->airlines)->currencies();

            $this->currencyOptions = ['scope' => $scope, 'currencies' => $currencies];
        }

        return $this->currencyOptions['currencies'];
    }

    /**
     * The currency the widgets show: the picked one if the books hold it, else
     * the VA currency if they do, else the first they hold. With no money at
     * all, the VA currency.
     */
    public function resolveCurrency(): string
    {
        $options = $this->getCurrencyOptions();
        $vaCurrency = (string) setting('units.currency');

        return match (true) {
            $this->currency !== null && in_array($this->currency, $options, true) => $this->currency,
            $options === [] || in_array($vaCurrency, $options, true)              => $vaCurrency,
            default                                                               => $options[0],
        };
    }

    /**
     * Only worth a picker when there is a choice to make.
     */
    public function hasCurrencyPicker(): bool
    {
        return count($this->getCurrencyOptions()) > 1;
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
        if (isset($this->getAddonBooks()[$this->book])) {
            return Livewire::make(AddonTabPanel::class, ['page' => static::class, 'tab' => $this->book])
                ->key(AddonTabPanel::class.'-'.$this->book);
        }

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
        if (!in_array($this->book, [self::BOOK_AIRLINE, self::BOOK_PILOTS], true) && !isset($this->getAddonBooks()[$this->book])) {
            $this->book = self::BOOK_AIRLINE;
        }

        parent::refreshFilters();

        $this->filters['currency'] = $this->resolveCurrency();
    }
}
