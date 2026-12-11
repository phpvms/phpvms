@props(['options', 'active' => [], 'searchError' => null])

{{--
  The flight manifest's filters: the active-filter chips, the Filters toggle and the filter form.
  Props: options (FlightManifest's airlines, flightTypes, subfleets, typeRatings, icaoTypes), active (chip labels),
  searchError. The fields bind with wire:model to App\Features\Flights\Livewire\FlightManifest, which applies
  them on apply() and resets them on clear().
--}}
<section class="vms-flight-filters px-4 pt-3.5 pb-4" aria-label="Flight filters" x-data="{ open: {{ count($active) > 0 ? 'true' : 'false' }} }">
    <div class="flex flex-wrap items-center gap-2.5">
        <div class="vms-flight-chips flex min-w-0 flex-1 flex-wrap gap-1.5" aria-label="Active filters">
            @foreach ($active as $chip)
                <x-ts-badge wire:key="chip-{{ \Illuminate\Support\Str::slug(\Illuminate\Support\Str::before($chip, ':')) }}" color="primary" light round class="vms-flight-chip px-3! py-1! text-[11.5px]! font-medium!">{{ $chip }}</x-ts-badge>
            @endforeach
        </div>
        <x-ts-button type="button" sm round light x-on:click="open = ! open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="flight-filter-form">Filters</x-ts-button>
    </div>

    @if ($searchError)
        <x-ts-alert color="red" light shadowless role="alert" class="mt-3">{{ $searchError }}</x-ts-alert>
    @endif

    <form id="flight-filter-form" wire:submit="apply" x-show="open" x-cloak class="vms-flight-filters-form mt-4 grid grid-cols-1 gap-x-3 gap-y-2.5 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
        <div class="grid gap-1">
            <x-ts-label for="filter-airline-id" label="Airline" />
            <x-ts-select.native id="filter-airline-id" wire:model="airlineId">
                <option value="">All airlines</option>
                @foreach ($options['airlines'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-ts-select.native>
        </div>
        <div class="grid gap-1">
            <x-ts-label for="filter-flight-type" label="Flight type" />
            <x-ts-select.native id="filter-flight-type" wire:model="flightType">
                <option value="">All types</option>
                @foreach ($options['flightTypes'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-ts-select.native>
        </div>
        <x-ts-input label="Flight number" wire:model="flightNumber" autocomplete="off" placeholder="104" />
        <x-ts-input label="Route code" wire:model="routeCode" autocomplete="off" placeholder="A" />
        <x-ts-input label="Departure" wire:model="depIcao" autocomplete="off" maxlength="8" placeholder="KDFW" />
        <x-ts-input label="Arrival" wire:model="arrIcao" autocomplete="off" maxlength="8" placeholder="KORD" />
        <div class="grid gap-1">
            <x-ts-label for="filter-subfleet-id" label="Subfleet" />
            <x-ts-select.native id="filter-subfleet-id" wire:model="subfleetId">
                <option value="">All subfleets</option>
                @foreach ($options['subfleets'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-ts-select.native>
        </div>
        <div class="grid gap-1">
            <x-ts-label for="filter-type-rating-id" label="Type rating" />
            <x-ts-select.native id="filter-type-rating-id" wire:model="typeRatingId">
                <option value="">All ratings</option>
                @foreach ($options['typeRatings'] as $rating)
                    <option value="{{ $rating['id'] }}">{{ $rating['type'] }} · {{ $rating['name'] }}</option>
                @endforeach
            </x-ts-select.native>
        </div>
        <div class="grid gap-1">
            <x-ts-label for="filter-icao-type" label="ICAO type" />
            <x-ts-select.native id="filter-icao-type" wire:model="icaoType">
                <option value="">All aircraft</option>
                @foreach ($options['icaoTypes'] as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </x-ts-select.native>
        </div>
        <div class="sm:col-span-2">
            <x-ts-input label="Free text" wire:model="search" autocomplete="off" placeholder="Airport, route, callsign" />
        </div>
        <x-ts-input label="Minimum distance" wire:model="distanceGreaterThan" inputmode="numeric" placeholder="0" />
        <x-ts-input label="Maximum distance" wire:model="distanceLessThan" inputmode="numeric" placeholder="Any" />
        <x-ts-input label="Minimum time" wire:model="timeGreaterThan" inputmode="numeric" placeholder="Minutes" />
        <x-ts-input label="Maximum time" wire:model="timeLessThan" inputmode="numeric" placeholder="Minutes" />
        <div class="grid gap-1">
            <x-ts-label for="filter-order-by" label="Sort by" />
            <x-ts-select.native id="filter-order-by" wire:model="orderBy">
                <option value="">Default</option>
                <option value="dpt_time">Departure time</option>
                <option value="arr_time">Arrival time</option>
                <option value="distance">Distance</option>
                <option value="flight_number">Flight number</option>
            </x-ts-select.native>
        </div>
        <div class="grid gap-1">
            <x-ts-label for="filter-sorted-by" label="Direction" />
            <x-ts-select.native id="filter-sorted-by" wire:model="sortedBy">
                <option value="">Default</option>
                <option value="asc">Ascending</option>
                <option value="desc">Descending</option>
            </x-ts-select.native>
        </div>
        <x-ts-input label="Page size" wire:model="limit" inputmode="numeric" placeholder="25" />

        <div class="vms-flight-filters-actions col-span-full flex justify-end gap-2">
            <x-ts-button submit sm wire:loading.attr="disabled" wire:target="apply,clear">
                <span wire:loading.remove wire:target="apply">Apply filters</span>
                <span wire:loading wire:target="apply">Updating results</span>
            </x-ts-button>
            <x-ts-button type="button" sm light wire:click="clear" wire:loading.attr="disabled" wire:target="apply,clear">Clear</x-ts-button>
        </div>
    </form>
</section>
