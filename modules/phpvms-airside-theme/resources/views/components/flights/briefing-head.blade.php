@props(['flight', 'hook', 'record'])

{{--
  The head of a flight briefing (flight page and OFP briefing). Props: flight (FlightDetailData), hook and
  record (for addon header buttons). Slot: more badges after the flight's own.
--}}
@php($summary = $flight->summary)
<header class="vms-briefing-head grid gap-3.5 px-1 pt-1.5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <x-vms::flights.ident
            size="lg"
            :callsign="$summary->callsign"
            :dpt="$summary->dpt"
            :arr="$summary->arr"
            :airline="$summary->airline?->name"
            :logo="$summary->airline?->logo"
        />
        <x-vms::page.actions :hook="$hook" :record="$record" />
    </div>
    <div class="flex flex-wrap gap-1.5">
        @if ($summary->type)
            <x-ts-badge color="secondary" light round class="vms-flight-pill">{{ $summary->type }}</x-ts-badge>
        @endif
        @if ($summary->distanceNm !== null)
            <x-ts-badge color="secondary" light round class="vms-flight-pill tabular-nums">{{ number_format($summary->distanceNm) }} nm</x-ts-badge>
        @endif
        @if ($summary->blockTime)
            <x-ts-badge color="secondary" light round class="vms-flight-pill tabular-nums">{{ __('airside.flights.block_of', ['time' => $summary->blockTime]) }}</x-ts-badge>
        @endif
        @if ($flight->cruiseLevel !== null)
            <x-ts-badge color="secondary" light round class="vms-flight-pill font-mono">FL{{ $flight->cruiseLevel }}</x-ts-badge>
        @endif
        @if ($summary->routeCode)
            <x-ts-badge color="secondary" light round class="vms-flight-pill">{{ $summary->routeCode }}</x-ts-badge>
        @endif
        {{ $slot }}
    </div>
</header>
