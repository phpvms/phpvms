{{--
    Finances header: the Reports header plus the book switcher (Airline books /
    Pilots' books) underneath it.
--}}
@include('filament.reports.partials.header', ['airlineOptions' => $airlineOptions])

<x-filament::tabs class="fi-finances-tabs" :label="__('common.finances')">
    <x-filament::tabs.item
        :active="$this->book === \App\Filament\Pages\Finances::BOOK_AIRLINE"
        wire:click="setBook('{{ \App\Filament\Pages\Finances::BOOK_AIRLINE }}')"
    >
        {{ __('filament.finances.books.airline') }}
    </x-filament::tabs.item>

    <x-filament::tabs.item
        :active="$this->book === \App\Filament\Pages\Finances::BOOK_PILOTS"
        wire:click="setBook('{{ \App\Filament\Pages\Finances::BOOK_PILOTS }}')"
    >
        {{ __('filament.finances.books.pilots') }}
    </x-filament::tabs.item>
</x-filament::tabs>
