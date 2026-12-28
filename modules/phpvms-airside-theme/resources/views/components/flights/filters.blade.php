@props(['options', 'active' => [], 'searchError' => null])

{{--
  The flight manifest's filters: the active-filter chips, the Filters toggle and the filter form.
  Props: options (FlightManifest's airlines, flightTypes, subfleets, typeRatings, icaoTypes), active (chip labels),
  searchError. The fields bind with wire:model to App\Features\Flights\Livewire\FlightManifest, which applies
  them on apply() and resets them on clear().
--}}
<section class="vms-flight-filters px-4 pt-3.5 pb-4" aria-label="{{ __('airside.flights.filters') }}" x-data="{ open: {{ count($active) > 0 ? 'true' : 'false' }} }">
    <div class="flex flex-wrap items-center gap-2.5">
        <div class="vms-flight-chips flex min-w-0 flex-1 flex-wrap gap-1.5" aria-label="{{ __('airside.flights.active_filters') }}">
            @foreach ($active as $chip)
                <x-ts-badge color="primary" light round wire:key="chip-{{ $loop->index }}" class="vms-flight-chip">{{ $chip }}</x-ts-badge>
            @endforeach
        </div>
        <x-ts-button type="button" sm round light x-on:click="open = ! open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="flight-filter-form">{{ __('common.filters') }}</x-ts-button>
    </div>

    @if ($searchError)
        <x-ts-alert color="red" light shadowless role="alert" class="mt-3">{{ $searchError }}</x-ts-alert>
    @endif

    <form id="flight-filter-form" wire:submit="apply" x-show="open" x-cloak class="vms-flight-filters-form mt-4 grid grid-cols-1 gap-x-3 gap-y-2.5 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
        <label class="vms-field"><span>{{ __('common.airline') }}</span>
            <select wire:model="airlineId">
                <option value="">{{ __('airside.flights.all_airlines') }}</option>
                @foreach ($options['airlines'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.flight_type') }}</span>
            <select wire:model="flightType">
                <option value="">{{ __('airside.flights.all_types') }}</option>
                @foreach ($options['flightTypes'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.flight_number') }}</span>
            <input type="text" wire:model="flightNumber" autocomplete="off" placeholder="104" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.route_code') }}</span>
            <input type="text" wire:model="routeCode" autocomplete="off" placeholder="A" />
        </label>
        <label class="vms-field"><span>{{ __('common.departure') }}</span>
            <input type="text" wire:model="depIcao" autocomplete="off" maxlength="8" placeholder="KDFW" />
        </label>
        <label class="vms-field"><span>{{ __('common.arrival') }}</span>
            <input type="text" wire:model="arrIcao" autocomplete="off" maxlength="8" placeholder="KORD" />
        </label>
        <label class="vms-field"><span>{{ trans_choice('common.subfleet', 1) }}</span>
            <select wire:model="subfleetId">
                <option value="">{{ __('airside.flights.all_subfleets') }}</option>
                @foreach ($options['subfleets'] as $value => $label)
                    @continue($value === '')
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.type_rating') }}</span>
            <select wire:model="typeRatingId">
                <option value="">{{ __('airside.flights.all_ratings') }}</option>
                @foreach ($options['typeRatings'] as $rating)
                    <option value="{{ $rating['id'] }}">{{ $rating['type'] }} · {{ $rating['name'] }}</option>
                @endforeach
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.icao_type') }}</span>
            <select wire:model="icaoType">
                <option value="">{{ __('airside.flights.all_aircraft') }}</option>
                @foreach ($options['icaoTypes'] as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
        </label>
        <label class="vms-field sm:col-span-2"><span>{{ __('airside.flights.free_text') }}</span>
            <input type="text" wire:model="search" autocomplete="off" placeholder="{{ __('airside.flights.free_text_placeholder') }}" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.min_distance') }}</span>
            <input type="text" wire:model="distanceGreaterThan" inputmode="numeric" placeholder="0" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.max_distance') }}</span>
            <input type="text" wire:model="distanceLessThan" inputmode="numeric" placeholder="{{ __('airside.flights.any') }}" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.min_time') }}</span>
            <input type="text" wire:model="timeGreaterThan" inputmode="numeric" placeholder="{{ trans_choice('common.minute', 2) }}" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.max_time') }}</span>
            <input type="text" wire:model="timeLessThan" inputmode="numeric" placeholder="{{ trans_choice('common.minute', 2) }}" />
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.sort_by') }}</span>
            <select wire:model="orderBy">
                <option value="">{{ __('airside.flights.default_order') }}</option>
                <option value="dpt_time">{{ __('airside.flights.departure_time') }}</option>
                <option value="arr_time">{{ __('airside.flights.arrival_time') }}</option>
                <option value="distance">{{ __('common.distance') }}</option>
                <option value="flight_number">{{ __('airside.flights.flight_number') }}</option>
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.direction') }}</span>
            <select wire:model="sortedBy">
                <option value="">{{ __('airside.flights.default_order') }}</option>
                <option value="asc">{{ __('airside.flights.ascending') }}</option>
                <option value="desc">{{ __('airside.flights.descending') }}</option>
            </select>
        </label>
        <label class="vms-field"><span>{{ __('airside.flights.page_size') }}</span>
            <input type="text" wire:model="limit" inputmode="numeric" placeholder="25" />
        </label>

        <div class="vms-flight-filters-actions col-span-full flex justify-end gap-2">
            <x-ts-button submit sm wire:loading.attr="disabled" wire:target="apply,clear">
                <span wire:loading.remove wire:target="apply">{{ __('airside.flights.apply_filters') }}</span>
                <span wire:loading wire:target="apply">{{ __('airside.flights.updating_results') }}</span>
            </x-ts-button>
            <x-ts-button type="button" sm light wire:click="clear" wire:loading.attr="disabled" wire:target="apply,clear">{{ __('airside.flights.clear') }}</x-ts-button>
        </div>
    </form>
</section>
