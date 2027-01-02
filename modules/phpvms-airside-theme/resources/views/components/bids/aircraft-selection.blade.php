@props([
    'subfleets',
    'selectedAircraft' => null,
    'subfleetId' => null,
    'aircraftId' => null,
    'editingSubfleet' => true,
    'editingAircraft' => true,
    'required' => false,
    'heading' => true,
])

{{--
  Aircraft assignment for a bid: pick a subfleet from a searchable x-vms::ui.select-menu, then an aircraft from an
  x-vms::ui.infinite-select, which searches on the server; a choice collapses to a card with Edit. Props: subfleets
  (EligibleSubfleetData collection), selectedAircraft (EligibleAircraftData of aircraftId, null while none is chosen),
  subfleetId, aircraftId, editingSubfleet, editingAircraft, required (aircraft required by policy), heading (false
  when the surrounding UI already titles the step: the legend stays for screen readers only).
  It calls the enclosing Livewire component's selectSubfleet, editSubfleet, aircraftPage, selectAircraft and
  editAircraft (see App\Features\Bids\Concerns\SelectsAircraft).
--}}
@php
    $chosenSubfleet = $subfleetId === null ? null : $subfleets->firstWhere('id', $subfleetId);
    $chosenAircraft = $aircraftId === null ? null : $selectedAircraft;
    $line = fn (array $parts): string => implode(' · ', array_filter($parts));
@endphp

<fieldset {{ $attributes->class('vms-aircraft-selection m-0 grid min-w-0 gap-3 p-0') }}>
    <legend @class(['mb-1 p-0 text-[15px] font-semibold', 'sr-only' => ! $heading])>{{ __('airside.bids.select_aircraft') }}</legend>

    @if ($heading && ! $chosenSubfleet)
        <p class="text-xs">{{ __('airside.bids.select_aircraft_hint') }}</p>
    @endif

    @if ($editingSubfleet || ! $chosenSubfleet)
        <div class="grid gap-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold tracking-wider uppercase">{{ trans_choice('common.subfleet', 1) }}</span>
                @if ($chosenSubfleet)
                    <x-ts-button type="button" xs light wire:click="selectSubfleet({{ $chosenSubfleet->id }})">{{ __('common.cancel') }}</x-ts-button>
                @endif
            </div>
            <x-vms::ui.select-menu
                wire:key="subfleet-select-{{ $subfleetId ?? 'none' }}"
                :placeholder="__('airside.bids.select_eligible_subfleet')"
                :search-placeholder="__('airside.bids.search_subfleets')"
                :empty-text="__('airside.bids.no_subfleet_matches')"
                :disabled="$subfleets->isEmpty()"
                :items="$subfleets->map(fn ($subfleet) => [
                    'value' => $subfleet->id,
                    'title' => $subfleet->displayName,
                    'sub' => $line([$subfleet->airlineIcao, $subfleet->icaoType]) ?: __('airside.bids.configured_subfleet'),
                    'meta' => $subfleet->availabilityLabel ?? trans_choice('airside.bids.available_count', $subfleet->eligibleAircraftCount),
                    'disabled' => $subfleet->disabled,
                ])->values()->all()"
                x-on:select="$wire.selectSubfleet($event.detail.value)"
            />
        </div>
    @else
        <x-ts-card round="md" shadowless bordered role="article" :aria-label="__('airside.bids.selected_subfleet')" class="grid min-w-0 gap-0.5 px-3! py-2.5!">
            <header class="flex items-center justify-between gap-2">
                <span>{{ __('airside.bids.selected_subfleet') }}</span>
                <x-ts-button type="button" xs light wire:click="editSubfleet">{{ __('common.edit') }}</x-ts-button>
            </header>
            <strong class="text-[13px]">{{ $chosenSubfleet->displayName }}</strong>
            <span class="text-xs">{{ trans_choice('airside.bids.eligible_aircraft_count', $chosenSubfleet->eligibleAircraftCount) }}</span>
        </x-ts-card>
    @endif

    @if ($chosenSubfleet)
        <div wire:loading wire:target="selectSubfleet,editAircraft">
            <div class="inline-flex min-w-0 items-center" role="status" aria-live="polite" aria-label="{{ __('airside.bids.loading_aircraft') }}"><x-ts-spinner sm :text="__('airside.bids.loading_aircraft')" /></div>
        </div>

        @if ($chosenSubfleet->eligibleAircraftCount === 0)
            <div class="grid gap-1 rounded-md px-3 py-2.5 text-[13px]" role="status">
                <strong>{{ __('airside.bids.no_eligible_aircraft') }}</strong>
                @if ($required)
                    <span>{{ __('airside.bids.no_aircraft_meets_policy') }}</span>
                @else
                    <span>{{ __('airside.bids.flight_only_bid_possible') }}</span>
                @endif
            </div>
        @elseif ($editingAircraft || ! $chosenAircraft)
            <div class="grid gap-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold tracking-wider uppercase">{{ __('airside.bids.eligible_aircraft') }}</span>
                    @if ($chosenAircraft)
                        <x-ts-button type="button" xs light wire:click="selectAircraft({{ $chosenAircraft->id }})">{{ __('common.cancel') }}</x-ts-button>
                    @endif
                </div>
                <div wire:key="aircraft-select-{{ $subfleetId }}">
                    <x-vms::ui.infinite-select
                        name="aircraft"
                        :id="'aircraft-select-'.\Illuminate\Support\Str::random(6)"
                        method="aircraftPage"
                        :placeholder="__('airside.bids.select_eligible_aircraft')"
                        :aria-label="__('airside.bids.search_aircraft')"
                        :empty-text="__('airside.bids.no_aircraft_matches')"
                        :error-text="__('airside.bids.aircraft_load_failed')"
                        x-on:change="$event.target.value && $wire.selectAircraft(Number($event.target.value))"
                    />
                </div>
            </div>
        @else
            <x-vms::bids.aircraft-card :label="__('airside.bids.selected_aircraft')" :aircraft="$chosenAircraft">
                <x-slot:action>
                    <x-ts-button type="button" xs light wire:click="editAircraft">{{ __('common.edit') }}</x-ts-button>
                </x-slot:action>
            </x-vms::bids.aircraft-card>
        @endif
    @endif
</fieldset>
