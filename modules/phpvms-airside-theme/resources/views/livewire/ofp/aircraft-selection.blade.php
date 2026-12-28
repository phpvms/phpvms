{{-- Aircraft selection on the OFP planning page. State comes from App\Features\Ofp\Livewire\AircraftSelection. --}}
<fieldset class="grid gap-3 rounded-md p-3" wire:key="ofp-aircraft-selection">
    <legend class="px-1">{{ __('airside.ofp.aircraft_assignment') }}</legend>
    <p class="text-[13px]">{{ __('airside.bids.select_aircraft_hint') }}</p>

    @if ($failure)
        <x-ts-alert color="red" light shadowless role="alert">{{ $failure }}</x-ts-alert>
    @endif

    <div class="grid gap-2" role="radiogroup" aria-label="{{ __('airside.ofp.eligible_subfleet') }}">
        <span class="text-[13px] font-medium">{{ __('airside.ofp.eligible_subfleet') }}</span>
        @forelse ($this->subfleets as $subfleet)
            <div wire:key="subfleet-{{ $subfleet->id }}" @class(['rounded-md px-3 py-2 text-left text-[13px]', 'opacity-60' => $subfleet->disabled])>
                <x-ts-radio
                    name="ofp_subfleet"
                    id="ofp-subfleet-{{ $subfleet->id }}"
                    value="{{ $subfleet->id }}"
                    :checked="$subfleetId === $subfleet->id"
                    :disabled="$subfleet->disabled"
                    wire:change="selectSubfleet({{ $subfleet->id }})"
                >
                    <x-slot:label>
                        <span class="flex min-w-0 items-center justify-between gap-3">
                            <span class="grid min-w-0">
                                <strong class="truncate">{{ $subfleet->displayName }}</strong>
                                <span class="truncate">{{ collect([$subfleet->airlineIcao, $subfleet->icaoType])->filter()->implode(' · ') ?: __('airside.bids.configured_subfleet') }}</span>
                            </span>
                            <span class="shrink-0 text-xs">{{ $subfleet->availabilityLabel ?? trans_choice('airside.bids.available_count', $subfleet->eligibleAircraftCount) }}</span>
                        </span>
                    </x-slot:label>
                </x-ts-radio>
            </div>
        @empty
            <p class="text-[13px]">{{ __('airside.ofp.no_subfleet') }}</p>
        @endforelse
    </div>

    @if ($subfleetId !== null)
        <div class="grid gap-2" aria-label="{{ __('airside.bids.eligible_aircraft') }}">
            <span class="text-[13px] font-medium">{{ __('common.aircraft') }}</span>
            @forelse ($this->aircraft as $aircraft)
                <x-ts-button
                    subtle
                    color="slate"
                    wire:key="aircraft-{{ $aircraft->id }}"
                    wire:click="chooseAircraft({{ $aircraft->id }})"
                    wire:loading.attr="disabled"
                    class="grid! justify-items-start gap-0.5! rounded-md px-3! py-2! text-left text-[13px]!"
                >
                    <strong class="font-mono">{{ $aircraft->registration }} · {{ $aircraft->icaoType }}</strong>
                    <span>{{ $aircraft->subfleetName }} · {{ $aircraft->airport?->icao }}</span>
                </x-ts-button>
            @empty
                <p class="text-[13px]">{{ __('airside.ofp.no_aircraft_in_subfleet') }}</p>
            @endforelse
        </div>
    @endif

    <div wire:loading wire:target="chooseAircraft">
        <div class="inline-flex min-w-0 items-center" role="status" aria-live="polite" aria-label="{{ __('airside.ofp.saving_aircraft') }}"><x-ts-spinner sm :text="__('airside.ofp.saving_aircraft')" /></div>
    </div>
</fieldset>
