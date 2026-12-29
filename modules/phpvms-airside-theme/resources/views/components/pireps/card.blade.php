@props(['pirep'])

{{--
  One logbook line (PirepCard). Prop: pirep (PirepListItemData). The whole line links to the PIREP.
  From md up the cells sit on the shared .vms-logbook-cols grid under the column heads; below md they wrap
  into three short lines and the .vms-logbook-label spans show as inline labels.
  Addon badges (SlotPirepRow badges) are inside the link: no links or buttons there.
--}}
@php
    $filed = $pirep->submittedAt ? \Illuminate\Support\Carbon::parse($pirep->submittedAt) : null;
@endphp
<a href="{{ route('frontend.pireps.show', ['id' => $pirep->id]) }}" wire:navigate {{ $attributes->class('vms-logbook-row vms-logbook-cols grid items-center gap-x-4 gap-y-1.5 px-4 py-3 no-underline sm:px-5') }}>
    <span class="vms-logbook-date flex items-baseline gap-1.5 md:flex-col md:gap-0">
        @if ($filed)
            <time datetime="{{ $pirep->submittedAt }}" class="contents">
                <b class="text-lg leading-none font-bold tabular-nums">{{ $filed->format('d') }}</b>
                <small class="text-[11px] font-medium uppercase">{{ $filed->format('D') }}</small>
            </time>
        @else
            <b class="text-lg leading-none font-bold">—</b>
        @endif
    </span>

    <span class="vms-logbook-flight flex min-w-0 items-center gap-2.5">
        <span class="vms-flight-summary-logo grid size-8 shrink-0 place-items-center overflow-hidden rounded-md text-[11px] font-semibold">
            @if ($pirep->airlineLogo)
                <img src="{{ $pirep->airlineLogo }}" alt="{{ $pirep->airlineName ?? '' }}" class="size-full object-contain" />
            @else
                {{ $pirep->airlineName ? mb_strtoupper(mb_substr(trim($pirep->airlineName), 0, 2)) : 'VA' }}
            @endif
        </span>
        <span class="grid min-w-0">
            <span class="flex min-w-0 flex-wrap items-center gap-x-1.5">
                <b class="vms-logbook-ident font-mono text-[13px] font-semibold">{{ $pirep->ident }}</b>
                <x-render-hook :hook="new \App\Hooks\Slots\SlotPirepRow(\App\Hooks\Slots\SlotPirepRow::BADGES, $pirep)" />
            </span>
            <small class="vms-logbook-muted truncate text-xs">{{ $pirep->aircraft ?? '—' }}</small>
        </span>
    </span>

    <span class="vms-logbook-route grid min-w-0">
        <span class="flex min-w-0 items-center gap-2">
            <b class="shrink-0 font-mono text-[15px] font-semibold">{{ $pirep->dpt }}</b>
            <x-ts-icon name="phosphor.arrow-right.light" class="vms-logbook-arrow size-3.5 shrink-0" aria-hidden="true" />
            <b class="truncate font-mono text-[15px] font-semibold">{{ $pirep->arr }}</b>
            @if ($pirep->distance)
                <span class="vms-logbook-muted shrink-0 font-mono text-xs tabular-nums">{{ $pirep->distance }}</span>
            @endif
        </span>
        <small class="vms-logbook-muted truncate text-xs">
            {{ __('airside.pireps.from_to', ['from' => $pirep->dptName ?? $pirep->dpt, 'to' => $pirep->arrName ?? $pirep->arr]) }}
        </small>
    </span>

    <span class="vms-logbook-nums flex flex-wrap gap-x-4 md:contents">
        <span class="vms-logbook-num"><span class="vms-logbook-label">{{ __('airside.pireps.time') }} </span>{{ $pirep->flightTime ?? '—' }}</span>
        <span class="vms-logbook-num"><span class="vms-logbook-label">{{ __('pireps.score') }} </span>{{ $pirep->score ?? '—' }}</span>
    </span>

    <span class="vms-logbook-state md:justify-self-center md:text-center xl:whitespace-nowrap">
        <x-ts-badge :color="\Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($pirep->stateColor)" light data-state="{{ $pirep->stateColor }}">{{ $pirep->state }}</x-ts-badge>
    </span>
</a>
