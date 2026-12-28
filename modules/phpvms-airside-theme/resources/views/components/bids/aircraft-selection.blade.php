@props([
    'subfleets',
    'aircraft' => [],
    'subfleetId' => null,
    'aircraftId' => null,
    'editingSubfleet' => true,
    'editingAircraft' => true,
    'required' => false,
    'heading' => true,
])

{{--
  Aircraft assignment for a bid: pick a subfleet, then an aircraft, each from a
  searchable x-vms::ui.select-menu; a choice collapses to a card with Edit. Props: subfleets (EligibleSubfleetData
  collection), aircraft (list of EligibleAircraftData for the chosen subfleet; null when they failed to load),
  subfleetId, aircraftId, editingSubfleet, editingAircraft, required (aircraft required by policy), heading (false
  when the surrounding UI already titles the step: the legend stays for screen readers only).
  It calls the enclosing Livewire component's selectSubfleet, editSubfleet, selectAircraft, editAircraft and
  retryAircraft (see App\Features\Bids\Livewire\AssignmentDrawer).
--}}
@php
    $chosenSubfleet = $subfleetId === null ? null : $subfleets->firstWhere('id', $subfleetId);
    $chosenAircraft = collect($aircraft ?? [])->firstWhere('id', $aircraftId);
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

    @if ($subfleetId !== null)
        <div wire:loading wire:target="selectSubfleet,editAircraft,retryAircraft">
            <div class="inline-flex min-w-0 items-center" role="status" aria-live="polite" aria-label="{{ __('airside.bids.loading_aircraft') }}"><x-ts-spinner sm :text="__('airside.bids.loading_aircraft')" /></div>
        </div>

        @if ($aircraft === null)
            <div class="grid gap-1.5 rounded-md px-3 py-2.5 text-[13px]" role="alert">
                <strong>{{ __('airside.bids.aircraft_unavailable') }}</strong>
                <span>{{ __('airside.bids.aircraft_load_failed') }}</span>
                <div><x-ts-button type="button" xs light wire:click="retryAircraft">{{ __('airside.bids.try_again') }}</x-ts-button></div>
            </div>
        @elseif ($aircraft === [])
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
                <x-vms::ui.select-menu
                    wire:key="aircraft-select-{{ $subfleetId }}"
                    :placeholder="__('airside.bids.select_eligible_aircraft')"
                    :search-placeholder="__('airside.bids.search_aircraft')"
                    :empty-text="__('airside.bids.no_aircraft_matches')"
                    :items="array_map(fn ($item) => [
                        'value' => $item->id,
                        'title' => $item->registration,
                        'sub' => $item->icaoType.' · '.$item->subfleetName,
                        'meta' => $item->airport?->icao ?? __('airside.bids.airport_unavailable'),
                    ], $aircraft)"
                    x-on:select="$wire.selectAircraft($event.detail.value)"
                />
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
