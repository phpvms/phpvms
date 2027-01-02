@props(['timeline', 'flight', 'facts', 'notes' => [], 'reports' => null])

{{--
  The timeline card of a flight briefing (flight page and OFP briefing). Props: timeline (a list of
  BriefingTimelineItemData), flight (FlightDetailData), facts (label => value, shown under the departure),
  notes (label => lines of small text shown under that fact),
  reports (ICAO => [METAR, TAF] from an OFP; null shows the live weather instead).
--}}
@php
    use App\Enums\BriefingItemKind;
    use App\Enums\BriefingStationRole;

    $summary = $flight->summary;
    // Items at the same offset from departure stack in one entry; items without an offset follow in list order.
    $stacks = \Modules\PhpvmsAirsideTheme\Support\TimelineStack::stack($timeline, fn ($item) => $item->offsetMinutes);
    $alternate = collect($timeline)->first(fn ($item) => $item->role === BriefingStationRole::Alternate);

    $clock = function (?\Carbon\CarbonImmutable $at): ?string {
        if ($at === null) {
            return null;
        }
        $at = $at->utc();

        return ($at->isSameDay(now('UTC')) ? __('airside.flights.today') : $at->format('j M')).' '.$at->format('H:i').'Z';
    };
    $level = fn (int $ft): string => $ft >= 18000 ? 'FL'.str_pad((string) intdiv($ft, 100), 3, '0', STR_PAD_LEFT) : number_format($ft).' ft';
@endphp
<section class="vms-briefing-timeline rounded-(--vms-radius-lg) border border-gray-200 bg-white py-2 pr-4 pl-2 sm:pr-7 sm:pl-4.5 dark:border-dark-700 dark:bg-dark-800" aria-label="{{ __('airside.flights.timeline') }}">
    <x-vms::timeline>
        @foreach ($stacks as $stackIndex => $stack)
            @php
                // The first item of a stack sets the entry's time, node and density.
                $lead = $stack[0];
                $leadKind = $lead->kind;
                $leadIsStation = $leadKind === BriefingItemKind::Station;
                [$time, $caption, $offset] = match (true) {
                    $leadIsStation && $lead->role === BriefingStationRole::Departure => [$flight->scheduledDeparture, __('airside.flights.departs'), null],
                    $leadIsStation && $lead->role === BriefingStationRole::Arrival => [$flight->scheduledArrival, __('airside.flights.arrives'), null],
                    $leadIsStation && $lead->role === BriefingStationRole::Alternate => [null, __('airside.flights.alternate_caption'), null],
                    $leadKind === BriefingItemKind::Route => [$summary->blockTime, __('airside.flights.block_caption'), null],
                    default => [null, null, $lead->offsetMinutes],
                };
                $node = match (true) {
                    $leadKind === BriefingItemKind::Phase => 'phase',
                    $leadKind === BriefingItemKind::Fix => 'fix',
                    $leadIsStation && $lead->role === BriefingStationRole::Alternate => 'alt',
                    $leadKind === BriefingItemKind::Route => 'hidden',
                    default => null,
                };
            @endphp
            <x-vms::timeline.entry
                wire:key="timeline-{{ $stackIndex }}"
                :offset="$offset"
                :time="$time"
                :caption="$caption"
                :node="$node"
                :compact="$leadKind === BriefingItemKind::Fix || $leadKind === BriefingItemKind::Phase"
            >
                @foreach ($stack as $itemIndex => $item)
                    @php
                        $kind = $item->kind;
                        $isStation = $kind === BriefingItemKind::Station;
                        $isAlternate = $isStation && $item->role === BriefingStationRole::Alternate;
                    @endphp
                    @if ($isStation)
                        <h2 class="m-0 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            @if ($isAlternate && ! $item->anchor)
                                <span class="text-sm font-semibold">{{ $item->title }}</span>
                            @else
                                <b class="text-3xl leading-none font-extrabold tracking-tight">{{ $item->anchor ?? '—' }}</b>
                                <span class="text-sm font-semibold text-dark-600 dark:text-dark-300">{{ $item->title }}</span>
                            @endif
                            @if ($isAlternate)
                                <x-ts-badge color="secondary" light round class="vms-flight-pill self-center">{{ $item->role->getLabel() }}</x-ts-badge>
                            @endif
                        </h2>

                        @if ($isStation && $item->role === BriefingStationRole::Departure)
                            <dl class="vms-briefing-facts m-0 grid grid-cols-3 gap-3.5 sm:grid-cols-5">
                                @foreach ($facts as $label => $value)
                                    <div class="min-w-0">
                                        <dt class="text-xs font-semibold text-dark-500 dark:text-dark-400">{{ $label }}</dt>
                                        <dd @class(['m-0 mt-0.5 text-[14.5px] font-bold tabular-nums', 'truncate' => $reports === null, 'wrap-break-word' => $reports !== null])>{{ $value }}</dd>
                                        @foreach ($notes[$label] ?? [] as $note)
                                            <dd class="m-0 mt-0.5 text-xs font-medium wrap-break-word text-dark-500 tabular-nums dark:text-dark-400">{{ $note }}</dd>
                                        @endforeach
                                    </div>
                                @endforeach
                            </dl>
                        @endif

                        @if ($item->anchor && $reports === null)
                            <livewire:flights::airport-weather lazy :key="'briefing-weather-'.$stackIndex.'-'.$itemIndex.'-'.$item->anchor" :icao="$item->anchor" />
                        @elseif ($item->anchor && $item->role)
                            <dl class="vms-briefing-reports m-0 grid gap-3">
                                @foreach (['METAR', 'TAF'] as $index => $term)
                                    <div class="min-w-0">
                                        <dt class="text-xs font-semibold text-dark-500 dark:text-dark-400">{{ $term }}</dt>
                                        @if ($reports[$item->anchor][$index] ?? null)
                                            <dd class="m-0 mt-1 rounded-lg bg-gray-100 p-3 font-mono text-[13px] whitespace-pre-wrap wrap-anywhere dark:bg-dark-900/60">{{ $reports[$item->anchor][$index] }}</dd>
                                        @else
                                            <dd class="m-0 mt-0.5 text-sm">{{ __('airside.ofp.not_available') }}</dd>
                                        @endif
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    @elseif ($kind === BriefingItemKind::Route)
                        <div class="vms-briefing-route flex flex-wrap items-center gap-x-0.5 gap-y-1" aria-label="{{ __('airside.flights.filed_route', ['route' => $item->title]) }}">
                            @foreach (preg_split('/\s+/', trim($item->title)) ?: [] as $token)
                                <x-ts-badge color="secondary" light round class="vms-flight-pill font-mono">{{ $token }}</x-ts-badge>
                            @endforeach
                        </div>
                    @elseif ($kind === BriefingItemKind::Notice)
                        <x-vms::briefing.notice :item="$item" :time="$item->at ? $clock($item->at) : null" />
                    @else
                        <div class="flex flex-wrap items-center gap-2.5 text-[13px] text-dark-600 dark:text-dark-300">
                            @if ($kind === BriefingItemKind::Fix)
                                <x-ts-badge color="secondary" light round class="vms-flight-pill font-mono">{{ $item->title }}</x-ts-badge>
                                @if ($item->viaAirway)
                                    <span class="font-mono text-[11.5px] text-dark-500 dark:text-dark-400">{{ $item->viaAirway }}</span>
                                @endif
                                @if ($item->detail)
                                    <span>{{ $item->detail }}</span>
                                @endif
                            @else
                                <b class="text-dark-900 dark:text-dark-50">{{ $item->title }}</b>
                            @endif
                            @if ($item->altitudeFt !== null)
                                <span class="ml-auto font-mono text-xs font-semibold tabular-nums">{{ $level($item->altitudeFt) }}</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </x-vms::timeline.entry>
        @endforeach

        @unless ($alternate)
            <x-vms::timeline.entry :caption="__('airside.flights.alternate_caption')" node="alt">
                <p class="m-0 text-[13.5px] text-dark-500 dark:text-dark-400">{{ __('airside.flights.no_alternate') }}</p>
            </x-vms::timeline.entry>
        @endunless
    </x-vms::timeline>
</section>
