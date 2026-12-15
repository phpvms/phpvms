@props(['title', 'flights', 'direction' => 'inbound'])

{{--
  One side of the airport traffic board. Props: title, flights (a collection of Flight with the airports loaded),
  direction (inbound shows the departure airport, outbound the arrival airport).
--}}
<x-ts-card :header="$title">
    @if ($flights->isEmpty())
        <p class="py-4 text-center text-[13px]">@lang('flights.none')</p>
    @else
        <x-ts-table compact :rows="$flights" :headers="[
            ['index' => 'ident', 'label' => __('airports.ident')],
            ['index' => 'other', 'label' => $direction === 'inbound' ? __('airports.departure') : __('airports.arrival')],
            ['index' => 'dpt_time', 'label' => __('flights.dep'), 'align' => 'right'],
            ['index' => 'arr_time', 'label' => __('flights.arr'), 'align' => 'right'],
        ]">
            @interact('column_ident', $flight)
                <a href="{{ route('frontend.flights.show', [$flight->id]) }}" wire:navigate class="font-mono font-semibold hover:underline">{{ $flight->ident }}</a>
            @endinteract
            @interact('column_other', $flight, $direction)
                @php($otherId = $direction === 'inbound' ? $flight->dpt_airport_id : $flight->arr_airport_id)
                @php($other = $direction === 'inbound' ? $flight->dpt_airport : $flight->arr_airport)
                {{ $other?->name }}
                <a href="{{ route('frontend.airports.show', ['id' => $otherId]) }}" wire:navigate class="font-mono hover:underline">{{ $other?->icao ?? $otherId }}</a>
            @endinteract
            @interact('column_dpt_time', $flight)
                <span class="font-mono">{{ $flight->dpt_time }}</span>
            @endinteract
            @interact('column_arr_time', $flight)
                <span class="font-mono">{{ $flight->arr_time }}</span>
            @endinteract
        </x-ts-table>
    @endif
</x-ts-card>
