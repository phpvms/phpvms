{{-- Period and airline pickers shared by the Reports and Finances headers. Needs $airlineOptions. --}}
{{-- Period picker: quick ranges plus an absolute range, in one panel. --}}
<x-filament::dropdown placement="bottom-end" width="xs" :menu="false" teleport>
    <x-slot name="trigger">
        <button type="button" class="fi-report-filter-trigger">
            <x-filament::icon
                icon="phosphor-calendar-dots-light"
                class="fi-report-filter-trigger-icon"
            />
            <span>{{ $this->getPeriodLabel() }}</span>
            <x-filament::icon
                :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CaretDownLight"
                class="fi-report-filter-trigger-caret"
            />
        </button>
    </x-slot>

    <div class="fi-report-picker">
        <p class="fi-report-picker-label">
            {{ __('filament.reports_absolute_range') }}
        </p>

        <div class="fi-report-picker-range">
            <input
                type="date"
                aria-label="{{ __('common.start_date') }}"
                max="{{ now()->toDateString() }}"
                wire:model="start"
            />
            <input
                type="date"
                aria-label="{{ __('common.end_date') }}"
                max="{{ now()->toDateString() }}"
                wire:model="end"
            />
        </div>

        <x-filament::button
            size="sm"
            class="fi-report-picker-apply"
            wire:click="applyCustomRange"
        >
            {{ __('filament.reports_apply_range') }}
        </x-filament::button>

        <p class="fi-report-picker-label">
            {{ __('filament.reports_quick_ranges') }}
        </p>

        <ul class="fi-report-picker-quick">
            @foreach (\App\Filament\Pages\Reports\BaseReportPage::PERIODS as $quickRange)
                <li>
                    <button
                        type="button"
                        aria-pressed="{{ $this->period === $quickRange ? 'true' : 'false' }}"
                        wire:click="setPeriod('{{ $quickRange }}')"
                    >
                        {{ \App\Filament\Pages\Reports\BaseReportPage::getQuickRangeLabel($quickRange) }}
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</x-filament::dropdown>

{{-- Airlines: multi-select, nothing ticked means every airline. --}}
<x-filament::dropdown placement="bottom-end" width="xs" :menu="false" teleport>
    <x-slot name="trigger">
        <button type="button" class="fi-report-filter-trigger">
            <x-filament::icon
                icon="phosphor-airplane-light"
                class="fi-report-filter-trigger-icon"
            />
            <span>{{ $this->getAirlinesLabel() }}</span>
            <x-filament::icon
                :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CaretDownLight"
                class="fi-report-filter-trigger-caret"
            />
        </button>
    </x-slot>

    <div class="fi-report-picker">
        <ul class="fi-report-picker-airlines">
            <li>
                <label>
                    <input
                        type="checkbox"
                        @checked(empty($this->airlines))
                        wire:click="clearAirlines"
                    />
                    <span>{{ __('filament.reports_all_airlines') }}</span>
                </label>
            </li>

            @foreach ($airlineOptions as $airlineId => $airlineName)
                <li>
                    <label>
                        <input
                            type="checkbox"
                            value="{{ $airlineId }}"
                            wire:model.live="airlines"
                        />
                        <span>{{ $airlineName }}</span>
                    </label>
                </li>
            @endforeach
        </ul>
    </div>
</x-filament::dropdown>
