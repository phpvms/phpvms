{{-- Currency picker: every widget shows the one currency picked here, nothing is converted. --}}
@php
    $currentCurrency = $this->resolveCurrency();
@endphp

<x-filament::dropdown placement="bottom-end" width="xs" :menu="false" teleport>
    <x-slot name="trigger">
        <button type="button" class="fi-report-filter-trigger">
            <x-filament::icon
                icon="phosphor-coins-light"
                class="fi-report-filter-trigger-icon"
            />
            <span>{{ $currentCurrency }}</span>
            <x-filament::icon
                :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CaretDownLight"
                class="fi-report-filter-trigger-caret"
            />
        </button>
    </x-slot>

    <div class="fi-report-picker">
        <p class="fi-report-picker-label">
            {{ __('filament.finances.currency') }}
        </p>

        <ul class="fi-report-picker-quick">
            @foreach ($this->getCurrencyOptions() as $currencyCode)
                <li>
                    <button
                        type="button"
                        aria-pressed="{{ $currencyCode === $currentCurrency ? 'true' : 'false' }}"
                        wire:click="setCurrency({{ \Illuminate\Support\Js::from($currencyCode) }})"
                    >
                        {{ $currencyCode }}
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</x-filament::dropdown>
