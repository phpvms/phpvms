{{-- Summary tab, right rail: the flight report numbers, the flight details, notes and fares. Empty values are left out. Variable: $pirep (PirepData). --}}
@php
    $numbers = collect([
        ['Flight time', $pirep->flightTime, $pirep->plannedFlightTime ? 'planned '.$pirep->plannedFlightTime : null],
        ['Distance', $pirep->distance, $pirep->plannedDistance ? 'planned '.$pirep->plannedDistance : null],
        ['Landing rate', $pirep->landingRate !== null ? round($pirep->landingRate).' fpm' : null, null],
        ['Fuel used', $pirep->fuelUsed, $pirep->blockFuel ? 'block '.$pirep->blockFuel : null],
        ['Cruise', $pirep->cruise, null],
    ])->filter(fn (array $number): bool => filled($number[1]));
    $details = collect([
        ['Airline', $pirep->airline],
        ['Flight type', $pirep->flightType],
        ['Status', $pirep->status],
        ['Route', $pirep->route],
    ])->filter(fn (array $detail): bool => filled($detail[1]));
@endphp
{{-- Sticky on the grid item: x-ts-card's own wrapper would hold the rail in place. --}}
<div class="min-[1100px]:sticky min-[1100px]:top-5">
<x-ts-card scope="airside.widget" role="complementary" aria-label="Flight report" class="vms-pirep-rail grid gap-1 p-2!">
    <div class="flex items-end justify-between gap-3 px-4 pt-3.5 pb-2">
        <h2 class="m-0 text-lg font-extrabold tracking-tight">Flight report</h2>
        @if ($pirep->score !== null)
            <p class="m-0 text-right leading-none">
                <b class="vms-pirep-score block text-4xl font-extrabold tabular-nums">{{ $pirep->score }}</b>
                <span class="text-xs text-dark-500 dark:text-dark-400">score</span>
            </p>
        @endif
    </div>

    @if ($numbers->isNotEmpty())
        <dl class="m-0 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-gray-200 bg-gray-200 dark:border-dark-700 dark:bg-dark-700">
            @foreach ($numbers->values() as $index => [$label, $value, $note])
                <div @class(['grid gap-0.5 bg-white px-3.5 py-3 dark:bg-dark-800', 'col-span-2' => $loop->last && $numbers->count() % 2 === 1])>
                    <dt class="text-xs text-dark-500 dark:text-dark-400">{{ $label }}</dt>
                    <dd class="m-0 text-base font-bold tabular-nums">{{ $value }}</dd>
                    @if ($note)
                        <dd class="m-0 text-[11px] text-dark-500 tabular-nums dark:text-dark-400">{{ $note }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    @endif

    @if ($details->isNotEmpty())
        <dl class="m-0 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2 px-4 py-3.5 text-[13px]">
            @foreach ($details as [$label, $value])
                <dt class="text-dark-500 dark:text-dark-400">{{ $label }}</dt>
                <dd @class(['m-0 text-right font-medium', 'font-mono text-xs break-words' => $label === 'Route'])>{{ $value }}</dd>
            @endforeach
        </dl>
    @endif

    @if ($pirep->notes)
        <div class="border-t border-gray-200 px-4 py-3.5 dark:border-dark-700">
            <h3 class="m-0 text-[13px] font-bold">Notes</h3>
            <p class="m-0 mt-1.5 text-[13px] whitespace-pre-wrap">{{ $pirep->notes }}</p>
        </div>
    @endif

    @if (count($pirep->fares) > 0)
        <div class="border-t border-gray-200 px-4 py-3.5 dark:border-dark-700">
            <h3 class="m-0 text-[13px] font-bold">Fares</h3>
            <dl class="m-0 mt-2 grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1.5 text-[13px]">
                @foreach ($pirep->fares as $fare)
                    <dt>{{ $fare->name }}@if ($fare->code) <span class="font-mono text-xs text-dark-500 dark:text-dark-400">{{ $fare->code }}</span>@endif</dt>
                    <dd class="m-0 text-right font-semibold tabular-nums">{{ $fare->count }}</dd>
                @endforeach
            </dl>
        </div>
    @endif
</x-ts-card>
</div>
