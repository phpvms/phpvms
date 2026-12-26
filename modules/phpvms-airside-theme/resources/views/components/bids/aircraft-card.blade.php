@props(['label', 'aircraft' => null])

{{-- An aircraft summary card (AircraftCard). Props: label, aircraft (an EligibleAircraftData or null: "Aircraft not selected"). Slot: action (e.g. an Edit button). --}}
<x-ts-card round="md" shadowless bordered role="article" :aria-label="$label" {{ $attributes->class('grid min-w-0 gap-0.5 px-3! py-2.5!') }}>
    <header class="flex items-center justify-between gap-2">
        <span>{{ $label }}</span>
        @isset($action)
            {{ $action }}
        @endisset
    </header>
    @if ($aircraft)
        <strong class="text-[13px]">{{ $aircraft->registration }} · {{ $aircraft->icaoType }}</strong>
        <span class="text-xs">{{ $aircraft->subfleetName }} · {{ $aircraft->airport?->icao ?? '' }}</span>
    @else
        <strong class="text-[13px]">{{ __('airside.bids.aircraft_not_selected') }}</strong>
    @endif
</x-ts-card>
