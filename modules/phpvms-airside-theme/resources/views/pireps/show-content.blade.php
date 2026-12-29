{{--
  Summary tab, main column: the flown route on the map, the event timeline, the ACARS log when there is one, and pilot comments.
  Variables: $pirep (PirepData), $record (the Pirep model, airports loaded).
--}}
@inject('shell', 'App\Features\Shell\ShellData')
@php
    use Modules\PhpvmsAirsideTheme\Support\PirepFlight;

    $point = fn ($airport) => $airport?->lat !== null && $airport?->lon !== null
        ? ['icao' => $airport->icao, 'lat' => (float) $airport->lat, 'lon' => (float) $airport->lon]
        : null;
    $from = $point($record->dpt_airport);
    $map = [
        'from'    => $from,
        'to'      => $point($record->arr_airport),
        'track'   => PirepFlight::track($pirep->id),
        'overlay' => false,
        'map'     => $shell->map()->toArray(),
    ];
    ['events' => $events, 'total' => $total] = PirepFlight::timeline($pirep->id);
    $hidden = count(array_filter($events, fn (array $event): bool => ! $event['key']));
    $tone = fn (?string $category): ?array => match ($category) {
        'violation' => ['red', __('airside.pireps.event_rule')],
        'milestone' => ['sky', __('airside.pireps.event_milestone')],
        default     => null,
    };
@endphp
<div class="vms-pirep-content grid min-w-0 gap-4">
    <x-ts-card scope="airside.widget" role="region" :aria-label="__('airside.pireps.flown_route')" class="p-3.5!">
        @if ($from)
            <div class="min-w-0" data-airside-island="route-map" wire:ignore>
                <script type="application/json">{!! json_encode($map, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
            </div>
        @else
            <div class="grid min-h-[180px] place-items-center rounded-md p-6 text-center text-sm text-dark-500 dark:text-dark-400" role="status">
                {{ __('airside.flights.map_unavailable') }}
            </div>
        @endif
    </x-ts-card>

    <x-render-hook :hook="new \App\Hooks\Slots\SlotPirepCards(\App\Hooks\Slots\SlotPirepCards::ROW, $record)" />

    <section class="vms-pirep-timeline rounded-(--vms-radius-lg) border border-gray-200 bg-white dark:border-dark-700 dark:bg-dark-800" aria-labelledby="pirep-timeline-title" x-data="{ all: false }">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5 dark:border-dark-700">
            <h2 id="pirep-timeline-title" class="m-0 text-base font-extrabold tracking-tight">{{ __('airside.pireps.timeline') }}</h2>
            @if ($hidden > 0)
                <x-ts-button flat sm x-on:click="all = ! all" x-bind:aria-pressed="all">
                    <span x-show="! all">{{ count($events) < $total ? __('airside.pireps.show_some_events', ['count' => count($events), 'total' => $total]) : __('airside.pireps.show_all_events', ['total' => $total]) }}</span>
                    <span x-show="all" x-cloak>{{ __('airside.pireps.key_events_only') }}</span>
                </x-ts-button>
            @endif
        </div>

        @if ($events === [])
            <p class="m-0 px-5 py-6 text-sm text-dark-500 dark:text-dark-400">{{ __('airside.pireps.no_events') }}</p>
        @else
            <div class="py-2 pr-4 pl-2 sm:pr-7 sm:pl-4.5">
                <x-vms::timeline>
                    @foreach ($events as $index => $event)
                        @php($badge = $tone($event['category']))
                        <x-vms::timeline.entry
                            wire:key="pirep-event-{{ $index }}"
                            :time="$event['time'] ? substr($event['time'], 0, 5).'Z' : null"
                            :caption="$event['phase']"
                            :node="$event['category'] === 'phase' ? 'phase' : ($event['key'] ? null : 'fix')"
                            :compact="! $event['key'] || $event['category'] === 'phase'"
                            :x-show="$event['key'] ? null : 'all'"
                            :x-cloak="! $event['key']"
                        >
                            <p @class(['m-0 flex flex-wrap items-center gap-2', 'text-sm font-semibold' => $event['key'] && $event['category'] !== 'phase', 'text-[13px] font-semibold' => $event['category'] === 'phase', 'text-[13px] text-dark-600 dark:text-dark-300' => ! $event['key']])>
                                @if ($badge)
                                    <x-ts-badge :color="$badge[0]" light sm :text="$badge[1]" />
                                @endif
                                <span class="min-w-0">{{ $event['text'] }}</span>
                            </p>
                        </x-vms::timeline.entry>
                    @endforeach
                </x-vms::timeline>
            </div>
        @endif
    </section>

    @if (count($pirep->logs) > 0)
        <x-ts-card scope="airside.widget" role="region" aria-labelledby="pirep-log-title" class="px-5! py-4!">
            <h2 id="pirep-log-title" class="m-0 text-base font-extrabold tracking-tight">{{ __('airside.pireps.acars_log') }}</h2>
            <ul class="m-0 mt-3 grid max-h-80 list-none gap-1 overflow-auto p-0">
                @foreach ($pirep->logs as $entry)
                    <li class="flex gap-3 font-mono text-xs">
                        <span class="whitespace-nowrap text-dark-500 dark:text-dark-400">{{ $entry->time ? \Illuminate\Support\Carbon::parse($entry->time)->format('H:i:s') : '—' }}</span>
                        <span>{{ $entry->message }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ts-card>
    @endif

    {{-- Anyone else gets the public thread alone, with no sign that staff comments exist --}}
    @if ($record->commentsReadableBy(auth()->user()))
        @include('pireps.show-comment-tabs')
    @else
        <livewire:comments::comment-thread :pirep="$record" />
    @endif
</div>
