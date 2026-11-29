{{--
    Finances header: the Reports header, then the book switcher as the
    admin's folder tabs on the banner's bottom edge (<x-admin.banner-tabs>).
    The page reserves the strip under the title row (.fi-finances-page in
    theme.css). Tabs are links, so the period and airline selection carry
    over through the session like they do between report pages.
--}}
@php
    use App\Filament\Pages\Finances;
@endphp

@include('filament.reports.partials.header', ['airlineOptions' => $airlineOptions])

<x-admin.banner-tabs
    :aria-label="__('common.finances')"
    :active="$this->book"
    :tabs="[
        [
            'key' => Finances::BOOK_AIRLINE,
            'label' => __('filament.finances.books.airline'),
            'icon' => 'phosphor-airplane-tilt-light',
            'url' => Finances::getUrl(['book' => Finances::BOOK_AIRLINE]),
        ],
        [
            'key' => Finances::BOOK_PILOTS,
            'label' => __('filament.finances.books.pilots'),
            'icon' => 'phosphor-identification-badge-light',
            'url' => Finances::getUrl(['book' => Finances::BOOK_PILOTS]),
        ],
    ]"
/>
