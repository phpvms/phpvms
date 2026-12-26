{{-- One weather card. State comes from App\Features\Flights\Livewire\AirportWeather. --}}
<x-vms::weather-detail-card :label="$label" :icao="$icao" :state="$state" :metar="$metar" :observed-at="$observedAt" :empty-label="$emptyLabel" :description="$description" :observed-clock="$observedClock">
    <x-slot:retry>
        <x-ts-button type="button" xs light wire:click="retry">{{ __('airside.weather.retry') }}</x-ts-button>
    </x-slot:retry>
</x-vms::weather-detail-card>
