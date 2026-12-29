{{-- Summary tab, right rail: the flight report numbers, the flight details, notes and fares. Empty values are left out. Variables: $pirep (PirepData), $record (Pirep). --}}
@php
    $numbers = collect([
        [__('airside.pireps.flight_time'), $pirep->flightTime, $pirep->plannedFlightTime ? __('airside.pireps.planned_value', ['value' => $pirep->plannedFlightTime]) : null],
        [__('common.distance'), $pirep->distance, $pirep->plannedDistance ? __('airside.pireps.planned_value', ['value' => $pirep->plannedDistance]) : null],
        [__('pireps.landing_rate'), $pirep->landingRate !== null ? round($pirep->landingRate).' fpm' : null, null],
        [__('airside.pireps.fuel_used'), $pirep->fuelUsed, $pirep->blockFuel ? __('airside.pireps.block_value', ['value' => $pirep->blockFuel]) : null],
        [__('airside.flights.cruise'), $pirep->cruise, null],
    ])->filter(fn (array $number): bool => filled($number[1]));
    $details = collect([
        [__('common.airline'), $pirep->airline],
        [__('airside.flights.flight_type'), $pirep->flightType],
        [__('common.status'), $pirep->status],
        [__('flights.route'), $pirep->route],
    ])->filter(fn (array $detail): bool => filled($detail[1]));
@endphp
<div class="grid min-w-0 content-start gap-4 min-[1100px]:has-[>aside:only-child]:sticky min-[1100px]:has-[>aside:only-child]:top-5">
<aside class="vms-pirep-rail grid gap-1 rounded-(--vms-radius-lg) border border-gray-200 bg-white p-2 dark:border-dark-700 dark:bg-dark-800" aria-label="{{ __('pireps.flight_report') }}">
    <div class="flex items-end justify-between gap-3 px-4 pt-3.5 pb-2">
        <h2 class="m-0 text-lg font-extrabold tracking-tight">{{ __('pireps.flight_report') }}</h2>
        @if ($pirep->score !== null)
            <p class="m-0 text-right leading-none">
                <b class="vms-pirep-score block text-4xl font-extrabold tabular-nums">{{ $pirep->score }}</b>
                <span class="text-xs text-dark-500 dark:text-dark-400">{{ __('airside.pireps.score_caption') }}</span>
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
                <dd @class(['m-0 text-right font-medium', 'font-mono text-xs break-words' => $label === __('flights.route')])>{{ $value }}</dd>
            @endforeach
        </dl>
    @endif

    @if ($pirep->notes)
        <div class="border-t border-gray-200 px-4 py-3.5 dark:border-dark-700">
            <h3 class="m-0 text-[13px] font-bold">{{ __('common.notes') }}</h3>
            <p class="m-0 mt-1.5 text-[13px] whitespace-pre-wrap">{{ $pirep->notes }}</p>
        </div>
    @endif

    @if (count($pirep->fares) > 0)
        <div class="border-t border-gray-200 px-4 py-3.5 dark:border-dark-700">
            <h3 class="m-0 text-[13px] font-bold">{{ trans_choice('pireps.fare', 2) }}</h3>
            <dl class="m-0 mt-2 grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1.5 text-[13px]">
                @foreach ($pirep->fares as $fare)
                    <dt>{{ $fare->name }}@if ($fare->code) <span class="font-mono text-xs text-dark-500 dark:text-dark-400">{{ $fare->code }}</span>@endif</dt>
                    <dd class="m-0 text-right font-semibold tabular-nums">{{ $fare->count }}</dd>
                @endforeach
            </dl>
        </div>
    @endif
</aside>
<x-render-hook :hook="new \App\Hooks\Slots\SlotPirepCards(\App\Hooks\Slots\SlotPirepCards::SIDE, $record)" />
</div>
