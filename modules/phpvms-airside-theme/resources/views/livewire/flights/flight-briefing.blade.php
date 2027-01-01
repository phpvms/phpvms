{{-- The flight briefing: head, route map, timeline and the "Before you fly" rail. State comes from App\Features\Flights\Livewire\FlightBriefing. --}}
@php
    use App\Enums\BriefingItemKind;
    use App\Enums\BriefingStationRole;

    $detail = $this->detail;
    $flight = $detail['flight'];
    $policy = $detail['policy'];
    $bid = $detail['bid'];
    $summary = $flight->summary;
    $briefing = $this->briefing;
    $ofp = $briefing->ofp;
    $action = $summary->primaryAction;

    // Items at the same offset from departure stack in one entry; items without an offset follow in list order.
    $stacks = \Modules\PhpvmsAirsideTheme\Support\TimelineStack::stack($briefing->timeline, fn ($item) => $item->offsetMinutes);
    $alternate = collect($briefing->timeline)->first(fn ($item) => $item->role === BriefingStationRole::Alternate);

    $clock = function (?\Carbon\CarbonImmutable $at): ?string {
        if ($at === null) {
            return null;
        }
        $at = $at->utc();

        return ($at->isSameDay(now('UTC')) ? __('airside.flights.today') : $at->format('j M')).' '.$at->format('H:i').'Z';
    };
    $level = fn (int $ft): string => $ft >= 18000 ? 'FL'.str_pad((string) intdiv($ft, 100), 3, '0', STR_PAD_LEFT) : number_format($ft).' ft';

    $hasBid = $action === 'overview';
    $canPlanOfp = $policy->simbriefEnabled && (! $policy->simbriefRequiresBid || $hasBid);
    $aircraft = $bid?->aircraft;
    $unavailable = $action === 'unavailable';
    $selecting = ! $hasBid && ! $unavailable;
    $subfleets = $selecting ? $this->selectionSubfleets() : collect();
    $aircraftChosen = $this->aircraftId !== null;
    // Without an aircraft policy, the aircraft is optional and the bid can be placed without one.
    $aircraftOptional = $selecting && ! $policy->aircraftRequired;
    $canBid = $selecting && ($aircraftChosen || $aircraftOptional);
    $steps = [
        'aircraft' => $hasBid || $aircraftChosen,
        'bid'      => $hasBid,
        'ofp'      => $ofp !== null,
        'fly'      => false,
    ];
    $done = count(array_filter($steps));
    $current = collect($steps)->reject(fn ($isDone, $key) => $key === 'aircraft' && $aircraftOptional)->search(false);
@endphp

<div class="grid gap-4">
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
            <x-vms::page.actions hook="flight-show" :record="$flight" />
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
            @if ($ofp)
                <x-ts-badge color="primary" light round class="vms-flight-pill vms-flight-pill--bid gap-1.5"><x-ts-icon name="phosphor.file-text.light" class="size-3.5" />{{ __('ui.ofp_ready') }}</x-ts-badge>
            @endif
        </div>
    </header>

    <div class="grid items-start gap-4 min-[1100px]:grid-cols-[minmax(0,1fr)_22.5rem]">
        {{-- grid-cols-1: the map canvas keeps a pixel width, which would hold an auto track open. --}}
        <div class="grid min-w-0 grid-cols-1 gap-4">
            <section class="vms-briefing-map rounded-(--vms-radius-lg) border border-gray-200 bg-white p-3.5 dark:border-dark-700 dark:bg-dark-800" aria-label="{{ __('flights.route') }}">
                <x-vms::flights.route-map :flight="$flight" :fixes="$briefing->plannedFixes" :overlay="false" />
            </section>

            <x-render-hook :hook="new \App\Hooks\Slots\SlotFlightCards(\App\Hooks\Slots\SlotFlightCards::ROW, $flight, $bid, auth()->user())" />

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
                                            @foreach ([
                                                __('common.distance') => $summary->distanceNm === null ? '—' : number_format($summary->distanceNm).' nm',
                                                __('pireps.block') => $summary->blockTime ?? '—',
                                                __('airside.flights.cruise') => $flight->cruiseLevel === null ? '—' : 'FL'.$flight->cruiseLevel,
                                                trans_choice('common.subfleet', 1) => $detail['subfleet'] ?? '—',
                                                __('airside.flights.alternate') => $alternate?->anchor ?? __('airside.flights.none'),
                                            ] as $label => $value)
                                                <div class="min-w-0">
                                                    <dt class="text-xs font-semibold text-dark-500 dark:text-dark-400">{{ $label }}</dt>
                                                    <dd class="m-0 mt-0.5 truncate text-[14.5px] font-bold tabular-nums">{{ $value }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endif

                                    @if ($item->anchor)
                                        <livewire:flights::airport-weather lazy :key="'briefing-weather-'.$stackIndex.'-'.$itemIndex.'-'.$item->anchor" :icao="$item->anchor" />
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
        </div>

        {{-- The rail sticks only while it is alone: a sticky column with addon cards would pin them out of reach. --}}
        <div class="grid min-w-0 content-start gap-4 min-[1100px]:has-[>aside:only-child]:sticky min-[1100px]:has-[>aside:only-child]:top-5">
        <aside class="vms-briefing-rail grid gap-1 rounded-(--vms-radius-lg) border border-gray-200 bg-white p-2 dark:border-dark-700 dark:bg-dark-800" aria-label="{{ __('airside.flights.before_you_fly') }}">
            <div class="px-4 pt-4 pb-3">
                <h2 class="m-0 text-lg font-extrabold tracking-tight">{{ __('airside.flights.before_you_fly') }}</h2>
                <p class="m-0 mt-1 text-[13px] text-dark-500 dark:text-dark-400">{{ __('airside.flights.steps_done', ['done' => $done, 'total' => count($steps)]) }}</p>
                <div class="mt-3.5 grid grid-cols-4 gap-1" aria-hidden="true">
                    @foreach (array_values($steps) as $index => $isDone)
                        <span @class(['h-1 rounded-full', 'bg-primary-600 dark:bg-primary-400' => $isDone, 'bg-gray-200 dark:bg-dark-700' => ! $isDone])></span>
                    @endforeach
                </div>
            </div>

            <ol class="m-0 list-none p-0">
                @php
                    $stepItems = [
                        ['key' => 'aircraft', 'number' => 1,
                            'title' => $hasBid ? ($aircraft ? __('airside.flights.aircraft_assigned') : __('airside.flights.no_aircraft_chosen')) : __('airside.flights.choose_aircraft'),
                            'note' => $hasBid
                                ? ($aircraft ? $aircraft->registration.' · '.($aircraft->subfleet?->name ?? $aircraft->icao) : __('airside.flights.flight_only_bid'))
                                : ($unavailable ? ($summary->availabilityReason ?? __('airside.flights.flight_unavailable')) : ($aircraftOptional ? __('airside.flights.aircraft_optional') : null))],
                        ['key' => 'bid', 'number' => 2,
                            'title' => $hasBid ? __('airside.flights.in_your_schedule') : __('airside.flights.bid_on_this_flight'),
                            'note' => $hasBid ? __('airside.flights.you_are_scheduled') : ($unavailable ? null : ($canBid ? __('airside.flights.places_the_bid') : __('airside.flights.choose_aircraft_first')))],
                        ['key' => 'ofp', 'number' => 3, 'title' => $ofp ? __('airside.ofp.generated') : __('airside.ofp.generate_the_ofp'), 'note' => $ofp ? null : (! $policy->simbriefEnabled ? __('airside.ofp.simbrief_disabled') : ($canPlanOfp ? __('airside.ofp.simbrief_builds_it') : __('airside.flights.bid_first')))],
                        ['key' => 'fly', 'number' => 4, 'title' => __('airside.flights.fly'), 'note' => null],
                    ];
                @endphp
                @foreach ($stepItems as $step)
                    @php
                        $isDone = $steps[$step['key']];
                        $isNow = $current === $step['key'] || ($step['key'] === 'fly' && $current === 'fly');
                    @endphp
                    <li wire:key="step-{{ $step['key'] }}" @class(['vms-briefing-step grid grid-cols-[2rem_minmax(0,1fr)] gap-3 rounded-2xl px-4 py-3.5', 'vms-briefing-step--now' => $isNow]) data-state="{{ $isDone ? 'done' : ($isNow ? 'now' : 'todo') }}">
                        <span @class(['grid size-8 place-items-center rounded-full border-[1.5px] text-[13px] font-extrabold', 'border-transparent bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $isDone, 'border-primary-600 bg-primary-600 text-white dark:border-primary-400 dark:bg-primary-400 dark:text-dark-950' => $isNow && ! $isDone, 'border-gray-200 text-dark-500 dark:border-dark-700 dark:text-dark-400' => ! $isDone && ! $isNow])>
                            @if ($isDone)
                                <x-ts-icon name="phosphor.check.light" class="size-4" />
                            @else
                                {{ $step['number'] }}
                            @endif
                        </span>
                        <div class="grid min-w-0 content-start gap-3">
                            <div>
                                <b class="block pt-1.5 text-[14.5px] font-bold">{{ $step['title'] }}</b>
                                @if ($step['note'])
                                    <p class="m-0 mt-0.5 text-[13px] text-dark-500 dark:text-dark-400">{{ $step['note'] }}</p>
                                @endif
                            </div>

                            @if ($step['key'] === 'aircraft' && $selecting)
                                <x-vms::bids.aircraft-selection
                                    :subfleets="$subfleets"
                                    :selected-aircraft="$this->selectedAircraft"
                                    :subfleet-id="$this->subfleetId"
                                    :aircraft-id="$this->aircraftId"
                                    :editing-subfleet="$this->editingSubfleet"
                                    :editing-aircraft="$this->editingAircraft"
                                    :required="$policy->aircraftRequired"
                                    :heading="false"
                                />
                            @elseif ($step['key'] === 'bid' && ! $hasBid)
                                @if ($unavailable)
                                    <x-ts-button type="button" block disabled>{{ __('airside.flights.unavailable') }}</x-ts-button>
                                @else
                                    @if ($this->failureMessage)
                                        <x-ts-alert color="red" light shadowless role="alert" data-failure="{{ $this->failureType }}">{{ $this->failureMessage }}</x-ts-alert>
                                    @endif
                                    <x-ts-button type="button" block wire:click="placeBid" wire:loading.attr="disabled" wire:target="placeBid" :disabled="! $canBid">
                                        <span wire:loading.remove wire:target="placeBid">{{ __('airside.flights.bid_on_flight') }}</span>
                                        <span wire:loading wire:target="placeBid">{{ __('airside.flights.placing_bid') }}</span>
                                    </x-ts-button>
                                @endif
                            @elseif ($step['key'] === 'ofp')
                                @if ($ofp)
                                    <dl class="vms-briefing-ofp m-0 grid grid-cols-2 gap-x-3.5 gap-y-2.5 rounded-xl border border-gray-200 p-3 dark:border-dark-700">
                                        @foreach ([
                                            __('airside.flights.block_fuel') => $ofp->blockFuel === null ? null : number_format($ofp->blockFuel).' '.$ofp->weightUnit,
                                            __('airside.flights.air_time') => $ofp->airTimeMinutes === null ? null : intdiv($ofp->airTimeMinutes, 60).':'.str_pad((string) ($ofp->airTimeMinutes % 60), 2, '0', STR_PAD_LEFT),
                                            'ZFW' => $ofp->zeroFuelWeight === null ? null : number_format($ofp->zeroFuelWeight).' '.$ofp->weightUnit,
                                            __('airports.runways') => ($ofp->departureRunway || $ofp->arrivalRunway) ? ($ofp->departureRunway ?? '—').' / '.($ofp->arrivalRunway ?? '—') : null,
                                            __('common.aircraft') => $ofp->aircraftRegistration,
                                        ] as $label => $value)
                                            @if ($value !== null)
                                                <div class="min-w-0">
                                                    <dt class="text-xs font-semibold text-dark-500 dark:text-dark-400">{{ $label }}</dt>
                                                    <dd class="m-0 truncate text-sm font-bold tabular-nums">{{ $value }}</dd>
                                                </div>
                                            @endif
                                        @endforeach
                                    </dl>
                                    <x-ts-button :href="$ofp->briefingUrl" wire:navigate light icon="phosphor.file-text.light">{{ __('airside.ofp.view') }}</x-ts-button>
                                @elseif ($canPlanOfp)
                                    <x-ts-button :href="$this->ofpPlanningUrl" wire:navigate light icon="phosphor.file-text.light">{{ __('airside.ofp.generate') }}</x-ts-button>
                                @endif
                            @elseif ($step['key'] === 'fly')
                                <div class="vms-briefing-fly grid gap-2.5">
                                    <p class="m-0 text-[13px] text-dark-500 dark:text-dark-400">{{ __('airside.flights.start_from_client') }}</p>
                                    <div class="flex flex-wrap items-center gap-2.5 not-has-[*]:hidden">
                                        <x-render-hook :hook="new \App\Hooks\Slots\SlotFlightActions($summary, $policy, auth()->user(), $bid, null)" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </aside>
        <x-render-hook :hook="new \App\Hooks\Slots\SlotFlightCards(\App\Hooks\Slots\SlotFlightCards::SIDE, $flight, $bid, auth()->user())" />
        </div>
    </div>
</div>
