{{--
    Finances header: the Reports header, then the book switcher as the
    admin's folder tabs on the banner's bottom edge (<x-admin.banner-tabs>).
    The page reserves the strip under the title row (.fi-finances-page in
    theme.css). Tabs are links, so the period and airline selection carry
    over through the session like they do between report pages; the picked
    currency rides along in their query string.

    When the books hold several currencies, a currency picker joins the period
    and airline pickers and the subheading names the currency shown.
--}}
@php
    use App\Filament\Pages\Finances;

    $hasCurrencyPicker = $this->hasCurrencyPicker();
@endphp

@include('filament.reports.partials.header', [
    'airlineOptions' => $airlineOptions,
    'extraFilters' => $hasCurrencyPicker ? 'filament.finances.partials.currency-filter' : null,
    'subheadingSuffix' => $hasCurrencyPicker ? $this->resolveCurrency() : null,
])

<x-admin.banner-tabs
    :aria-label="__('common.finances')"
    :active="$this->book"
    :tabs="[
        [
            'key' => Finances::BOOK_AIRLINE,
            'label' => __('filament.finances.books.airline'),
            'icon' => 'phosphor-airplane-tilt-light',
            'url' => Finances::getUrl(array_filter(['book' => Finances::BOOK_AIRLINE, 'currency' => $this->currency])),
        ],
        [
            'key' => Finances::BOOK_PILOTS,
            'label' => __('filament.finances.books.pilots'),
            'icon' => 'phosphor-identification-badge-light',
            'url' => Finances::getUrl(array_filter(['book' => Finances::BOOK_PILOTS, 'currency' => $this->currency])),
        ],
        ...array_values(array_map(fn (\App\Features\AdminTabs\AdminTab $tab): array => [
            'key' => $tab->key,
            'label' => $tab->label,
            'icon' => $tab->iconOrDefault(),
            'badge' => $tab->badge,
            'url' => Finances::getUrl(array_filter(['book' => $tab->key, 'currency' => $this->currency])),
        ], $this->getAddonBooks())),
    ]"
/>
