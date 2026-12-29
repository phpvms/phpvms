@extends('app')
@inject('shell', 'App\Features\Shell\ShellData')

@section('title', __('airside.ofp.briefing_title'))

@php
    $flight = $briefing->flight;
    $globeData = [
        'map' => $shell->map(),
        'departure' => $flight->departure,
        'arrival' => $flight->arrival,
        'plannedFixes' => $briefing->plannedFixes,
    ];
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
    $weather = [
        __('airside.ofp.departure_metar') => $briefing->weather['departureMetar'] ?? '',
        __('airside.ofp.departure_taf') => $briefing->weather['departureTaf'] ?? '',
        __('airside.ofp.arrival_metar') => $briefing->weather['arrivalMetar'] ?? '',
        __('airside.ofp.arrival_taf') => $briefing->weather['arrivalTaf'] ?? '',
    ];
@endphp

@section('content')
<x-vms::page name="simbrief-briefing" :label="__('airside.ofp.briefing_title')" :record="$briefing">
    <header class="flex flex-wrap items-center justify-between gap-4 pb-4">
        <x-vms::flights.ident
            size="lg"
            :callsign="$flight->summary->callsign"
            :dpt="$flight->summary->dpt"
            :arr="$flight->summary->arr"
            :airline="$flight->summary->airline?->name"
            :logo="$flight->summary->airline?->logo"
            :aircraft="$briefing->aircraft->registration.' · '.$briefing->aircraft->icaoType"
        />
        <x-vms::page.actions hook="simbrief-briefing" :record="$briefing">
            <x-ts-badge color="slate" light class="uppercase">{{ __('airside.ofp.completed_briefing') }}</x-ts-badge>
        </x-vms::page.actions>
    </header>

    <x-ts-card :header="__('flights.route')">
        <div data-airside-island="briefing-globe" class="min-w-0">
            <script type="application/json">{!! json_encode($globeData, $jsonFlags) !!}</script>
            <div data-role="map" class="h-[280px] overflow-hidden rounded-md"></div>
            <div data-role="empty" hidden class="grid min-h-[180px] place-items-center rounded-md p-6 text-center" role="status">
                {{ __('airside.flights.map_unavailable') }}
            </div>
        </div>
    </x-ts-card>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.45fr)_minmax(18rem,0.75fr)]">
        <x-ts-card :header="__('airside.ofp.operational_summary')">
            <div class="grid gap-3">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-md p-3">
                        <dt>{{ trans_choice('common.flight', 1) }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $flight->summary->callsign }}</dd>
                    </div>
                    <div class="rounded-md p-3">
                        <dt>{{ __('common.aircraft') }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $briefing->aircraft->registration }}</dd>
                    </div>
                    <div class="rounded-md p-3">
                        <dt>{{ __('airside.flights.scheduled_departure') }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $flight->scheduledDeparture ?? __('airside.flights.not_scheduled') }}</dd>
                    </div>
                    <div class="rounded-md p-3">
                        <dt>{{ __('airside.flights.scheduled_arrival') }}</dt>
                        <dd class="mt-1 font-mono text-sm">{{ $flight->scheduledArrival ?? __('airside.flights.not_scheduled') }}</dd>
                    </div>
                </dl>

                <p>{{ __('airside.ofp.atc_plan') }}</p>
                <pre>{{ $briefing->atcPlan ?: __('airside.ofp.no_atc_plan') }}</pre>

                <p>{{ __('flights.weather') }}</p>
                <dl class="grid gap-3 sm:grid-cols-2">
                    @foreach ($weather as $label => $text)
                        <div class="rounded-md p-3">
                            <dt>{{ $label }}</dt>
                            <dd class="mt-1 font-mono text-xs">{{ $text ?: __('airside.ofp.not_available') }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </x-ts-card>

        <livewire:ofp::briefing-actions :briefing-id="$briefing->id" />
    </div>

    <x-ts-card :header="__('airside.ofp.text_ofp')">
        <div class="grid gap-3">
            @if (count($briefing->textSections))
                <x-ts-tab selected="section-0">
                    @foreach ($briefing->textSections as $index => $section)
                        <x-ts-tab.items tab="section-{{ $index }}" :title="$section['title']">
                            {{-- Sanitised server-side by App\Support\SimBriefPlanHtml (allowlisted tags and attributes, script subtrees dropped, non-http URLs stripped). --}}
                            <pre>{!! $section['html'] !!}</pre>
                        </x-ts-tab.items>
                    @endforeach
                </x-ts-tab>
            @else
                <pre>{{ __('airside.ofp.no_text_ofp') }}</pre>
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
    @airsideVite('resources/js/islands/briefing-globe.ts')
@endsection
