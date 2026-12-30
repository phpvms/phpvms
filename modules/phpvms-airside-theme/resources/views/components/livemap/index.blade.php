@props(['updateIntervalSeconds', 'initialCenter' => null, 'map', 'rail' => false])

{{--
  The live map: a full-bleed map with the flight list floating on the left; the selected
  flight's details open under it. The live-map island (resources/js/islands/live-map.ts) polls,
  fills the counts and the list, filters by stage and search, and draws the selection.
  Props: updateIntervalSeconds, initialCenter ({lat, lon} or null), map (MapConfigData array),
  rail (collapse the sidebar to its rail while the map is open; the pilot's own setting is
  put back on leaving). The size comes from the caller's classes.
--}}
@php
    $config = [
        'updateIntervalSeconds' => $updateIntervalSeconds,
        'initialCenter' => $initialCenter,
        'map' => $map,
        'stages' => \Modules\PhpvmsAirsideTheme\Support\LiveMapStages::map(),
        'pirepUrl' => route('frontend.pireps.show', ['id' => '__PIREP__']),
    ];
    $filters = ['all' => __('airside.live_map.all'), 'departing' => __('airside.live_map.departing'), 'enroute' => __('airside.live_map.enroute'), 'arriving' => __('airside.live_map.arriving'), 'ground' => __('airside.live_map.ground')];
    $stats = ['all' => __('airside.live_map.live'), 'airborne' => __('airside.live_map.airborne'), 'arriving' => __('airside.live_map.arriving'), 'ground' => __('airside.live_map.ground')];
@endphp

<div {{ $attributes->class('vms-live group/live relative overflow-hidden') }} data-airside-island="live-map" @if ($rail) data-live-rail @endif>
    <script type="application/json">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>

    <div data-live-map class="vms-live-map absolute inset-0" wire:ignore></div>

    <button type="button" data-live-toggle="list" aria-controls="vms-live-list" aria-expanded="true" aria-label="{{ __('airside.live_map.live_flights') }}" title="{{ __('airside.live_map.live_flights') }}" class="vms-live-toggle group/toggle absolute top-4 z-10 left-[24.5rem] grid group-data-list-collapsed/live:left-4 size-10 cursor-pointer place-items-center rounded-full transition-[scale,background-color] active:scale-[0.96] max-md:hidden">
        <x-ts-icon icon="phosphor.caret-left.light" class="size-4 transition-transform group-aria-[expanded=false]/toggle:rotate-180" />
    </button>

    <section id="vms-live-list" class="vms-live-panel md:group-data-list-collapsed/live:hidden absolute top-4 bottom-4 left-4 z-10 flex w-[23rem] flex-col overflow-hidden max-md:right-4 max-md:bottom-auto max-md:max-h-[45%] max-md:w-auto max-md:group-data-selected/live:h-[60%] max-md:group-data-selected/live:max-h-none" aria-labelledby="vms-live-title">
        <header class="vms-live-header grid gap-3 p-4 max-md:group-data-selected/live:hidden">
            <div class="flex items-center justify-between gap-3">
                <p class="vms-live-eyebrow m-0 text-[11px] font-bold tracking-[0.14em] uppercase">{{ __('airside.live_map.operations') }}</p>
                <p class="vms-live-pulse m-0 flex items-center gap-1.5 text-xs">{{ __('airside.live_map.live') }}</p>
            </div>
            <h1 id="vms-live-title" class="vms-live-title m-0 text-3xl leading-none font-extrabold tracking-tight">{!! __('airside.live_map.title', ['flights' => '<span>'.e(__('airside.live_map.title_flights')).'</span>']) !!}</h1>
            <dl class="m-0 grid grid-cols-4 gap-1.5 max-md:hidden">
                @foreach ($stats as $key => $label)
                    <div class="vms-live-stat flex min-w-0 flex-col-reverse gap-px px-2.5 py-2">
                        <dt class="truncate text-[11px]">{{ $label }}</dt>
                        <dd data-live-stat="{{ $key }}" class="m-0 text-lg font-semibold tabular-nums">0</dd>
                    </div>
                @endforeach
            </dl>
        </header>

        <div class="grid gap-2.5 px-4 pt-3.5 pb-2.5 max-md:group-data-selected/live:hidden">
            <x-ts-input type="search" icon="phosphor.magnifying-glass.light" :placeholder="__('airside.live_map.search_placeholder')" :aria-label="__('airside.live_map.search')" data-live-search />
            <div class="flex flex-wrap gap-1" role="group" aria-label="{{ __('airside.live_map.filter_by_stage') }}">
                @foreach ($filters as $key => $label)
                    <x-ts-button :color="$key === 'all' ? 'primary' : 'secondary'" :flat="$key !== 'all'" round xs type="button" data-live-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}" class="vms-live-filter whitespace-nowrap">{{ $label }}</x-ts-button>
                @endforeach
            </div>
            {{-- The island copies these classes onto a filter when its aria-pressed changes. --}}
            <template data-tpl="filter-pressed"><x-ts-button color="primary" round xs type="button" class="vms-live-filter whitespace-nowrap" /></template>
            <template data-tpl="filter-idle"><x-ts-button color="secondary" flat round xs type="button" class="vms-live-filter whitespace-nowrap" /></template>
        </div>

        <div data-live-list class="min-h-40 flex-1 overflow-y-auto px-2 pb-3 max-md:group-data-selected/live:pt-2" aria-label="{{ __('airside.live_map.live_flights') }}"></div>

        {{-- The selected flight slides open under the list, up to half of the panel. --}}
        <div class="vms-live-slide grid max-h-[50%] min-h-0">
            <div class="flex min-h-0 flex-col overflow-hidden">
                <section data-live-overlay class="flex min-h-0 flex-col" aria-label="{{ __('airside.flights.selected_flight') }}"></section>
            </div>
        </div>
    </section>

    <x-vms::livemap.templates detailed />
</div>
