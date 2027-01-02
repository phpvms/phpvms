@extends('app')
@inject('shell', 'App\Features\Shell\ShellData')

@section('title', __('airside.ofp.briefing_title'))

@php
    $flight = $briefing->flight;
    $summary = $flight->summary;
    $alternate = collect($flightBriefing->timeline)->first(fn ($item) => $item->role === \App\Enums\BriefingStationRole::Alternate);
    // Code-like text (ATC plan, text OFP) shares one size with the timeline's METAR and TAF boxes.
    $code = 'm-0 rounded-lg bg-gray-100 p-3 font-mono text-[13px] whitespace-pre-wrap wrap-anywhere dark:bg-dark-900/60';
@endphp

@section('content')
<x-vms::page name="simbrief-briefing" :label="__('airside.ofp.briefing_title')" :record="$briefing" class="grid-cols-1">
    <x-ts-link :href="route('frontend.flights.show', $summary->id)" :text="__('airside.ofp.back_to_briefing', ['callsign' => $summary->callsign])" icon="phosphor.arrow-left.light" sm navigate class="w-fit" wire:navigate />

    <div class="grid grid-cols-1 gap-4">
        <x-vms::flights.briefing-head :flight="$flight" hook="simbrief-briefing" :record="$briefing">
            <x-ts-badge color="slate" light round class="vms-flight-pill">{{ __('airside.ofp.completed_briefing') }}</x-ts-badge>
        </x-vms::flights.briefing-head>

        <div class="grid grid-cols-1 items-start gap-4 min-[1100px]:grid-cols-[minmax(0,1fr)_22.5rem]">
            <div class="grid min-w-0 grid-cols-1 gap-4">
                <x-vms::flights.briefing-map :flight="$flight" :fixes="$flightBriefing->plannedFixes" />

                <x-vms::flights.briefing-timeline :timeline="$flightBriefing->timeline" :flight="$flight" :reports="$reports" :facts="[
                    __('common.aircraft') => $briefing->aircraft->registration.' · '.$briefing->aircraft->icaoType,
                    trans_choice('common.subfleet', 1) => $briefing->aircraft->subfleetName,
                    __('airside.flights.scheduled_departure') => $flight->scheduledDeparture ?? __('airside.flights.not_scheduled'),
                    __('airside.flights.scheduled_arrival') => $flight->scheduledArrival ?? __('airside.flights.not_scheduled'),
                    __('common.distance') => $summary->distanceNm === null ? '—' : number_format($summary->distanceNm).' nm',
                    __('pireps.block') => $summary->blockTime ?? '—',
                    __('airside.flights.cruise') => $flight->cruiseLevel === null ? '—' : 'FL'.$flight->cruiseLevel,
                    __('airside.flights.alternate') => $alternate?->anchor ?? __('airside.flights.none'),
                ]" />

                <x-ts-card scope="airside.widget" :header="__('airside.ofp.atc_plan')">
                    @if ($briefing->atcPlan)
                        <pre class="{{ $code }}">{{ $briefing->atcPlan }}</pre>
                    @else
                        <p class="m-0 text-sm">{{ __('airside.ofp.no_atc_plan') }}</p>
                    @endif
                </x-ts-card>
            </div>

            <div class="min-w-0 min-[1100px]:sticky min-[1100px]:top-5">
                <livewire:ofp::briefing-actions :briefing-id="$briefing->id" />
            </div>
        </div>
    </div>

    <x-ts-card scope="airside.widget" :header="__('airside.ofp.text_ofp')">
        <div class="grid gap-3">
            @if (count($briefing->textSections))
                <x-ts-tab selected="section-0" scroll-on-mobile shadowless paddingless>
                    @foreach ($briefing->textSections as $index => $section)
                        <x-ts-tab.items tab="section-{{ $index }}" :title="$section['title']">
                            {{-- Sanitised server-side by App\Support\SimBriefPlanHtml (allowlisted tags and attributes, script subtrees dropped, non-http URLs stripped). --}}
                            {{-- Fixed-width columns: scroll sideways instead of wrapping. --}}
                            <pre class="m-0 overflow-x-auto pt-4 font-mono text-[13px]">{!! $section['html'] !!}</pre>
                        </x-ts-tab.items>
                    @endforeach
                </x-ts-tab>
            @else
                <p class="m-0 text-sm">{{ __('airside.ofp.no_text_ofp') }}</p>
            @endif

            @if (count($briefing->images))
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($briefing->images as $image)
                        <a href="{{ $image['url'] }}" target="_blank" rel="noopener" class="overflow-hidden rounded-md">
                            <img src="{{ $image['url'] }}" alt="{{ $image['name'] }}" class="w-full" loading="lazy" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </x-ts-card>
</x-vms::page>
@endsection

@section('scripts')
    @airsideVite(['resources/js/islands/route-map.ts'])
@endsection
