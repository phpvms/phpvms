{{-- PIREP header: the flight identity (as on the flight briefing), the facts as pills, and the state. Variable: $pirep (PirepData). --}}
@php
    $filed = $pirep->submittedAt ? \Illuminate\Support\Carbon::parse($pirep->submittedAt)->format('j M Y, H:i').'Z' : null;
    $source = $pirep->sourceName ? $pirep->source.' · '.$pirep->sourceName : $pirep->source;
@endphp
<header class="vms-pirep-head flex flex-wrap items-start justify-between gap-x-6 gap-y-3.5 px-1 pt-1.5">
    {{-- The ident below renders spans only; the page still needs its title. --}}
    <h1 class="sr-only">{{ $pirep->ident }}</h1>
    <div class="grid min-w-0 gap-3.5">
        <x-vms::flights.ident
            size="lg"
            :callsign="$pirep->ident"
            :dpt="$pirep->dpt"
            :arr="$pirep->arr"
            :airline="$pirep->airline"
            :logo="$pirep->airlineLogo"
        />
        <div class="flex flex-wrap gap-1.5">
            @if ($pirep->aircraft)
                <x-ts-badge scope="airside.pill" color="none" class="vms-flight-pill px-2.5 py-0.5 text-xs font-semibold">{{ $pirep->aircraft }}</x-ts-badge>
            @endif
            @if ($pirep->pilotName)
                <x-ts-badge scope="airside.pill" color="none" class="vms-flight-pill px-2.5 py-0.5 text-xs font-semibold">{{ $pirep->pilotName }}@if ($pirep->pilotRank) · {{ $pirep->pilotRank }}@endif</x-ts-badge>
            @endif
            @if ($filed)
                <x-ts-badge scope="airside.pill" color="none" class="vms-flight-pill px-2.5 py-0.5 text-xs font-semibold tabular-nums">Filed {{ $filed }}</x-ts-badge>
            @endif
            @if ($source)
                <x-ts-badge scope="airside.pill" color="none" class="vms-flight-pill px-2.5 py-0.5 text-xs font-semibold">{{ $source }}</x-ts-badge>
            @endif
        </div>
    </div>
    <x-ts-badge :color="\Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($pirep->stateColor)" light data-state="{{ $pirep->stateColor }}" class="shrink-0">{{ $pirep->state }}</x-ts-badge>
</header>
