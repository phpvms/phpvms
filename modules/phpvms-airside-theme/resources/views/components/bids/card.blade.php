@props(['row'])

{{--
  One reserved dispatch (BidCard). Prop: row (a BidRowData). Renders the ident header, the ETE / Dist / Aircraft
  stats, the expiry, then the actions: Cancel (inline confirm), View or Generate OFP, and the bids.row.actions outlet.
  The Cancel button calls the parent Livewire component's removeBid(flightId).
--}}
@php
    $flight = $row->flight;
    $stats = [
        ['label' => 'ETE', 'value' => $flight?->blockTime],
        ['label' => __('airside.bids.dist'), 'value' => $flight?->distanceNm !== null ? $flight->distanceNm.'NM' : null],
        ['label' => __('common.aircraft'), 'value' => $row->aircraft ? $row->aircraft->registration.' · '.$row->aircraft->icaoType : null],
    ];
@endphp
<x-ts-card {{ $attributes->class('vms-bid-card') }}>
    <x-slot:header>
        <div class="flex items-start justify-between gap-2">
            @if ($flight)
                <x-vms::flights.ident
                    stacked
                    :callsign="$flight->callsign"
                    :dpt="$flight->dpt"
                    :arr="$flight->arr"
                    :airline="$flight->airline?->name"
                    :logo="$flight->airline?->logo"
                    :href="route('frontend.flights.show', $row->bid->flightId)"
                />
            @else
                <span class="font-mono">{{ $row->bid->flightId }}</span>
            @endif

            @if ($row->tourName)
                <x-ts-badge color="primary" light sm>{{ $row->tourLeg ? __('airside.bids.tour_leg', ['leg' => $row->tourLeg]) : __('bids.tour') }}</x-ts-badge>
            @endif
        </div>
    </x-slot:header>

    <x-vms::ui.stats :items="$stats" :columns="3" />
    @if ($row->bid->aircraftReleased)
        <x-ts-alert color="amber" light shadowless class="mt-2" role="status">{{ __('airside.bids.aircraft_released') }}</x-ts-alert>
    @endif
    <p class="mt-2 text-xs">
        @if ($row->expiresAt)
            @php($expires = \Illuminate\Support\Carbon::parse($row->expiresAt)->utc())
            {{ __('common.expires') }} <time datetime="{{ $expires->toIso8601String() }}" x-data x-text="new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date($el.dateTime))">{{ $expires->format('M j, Y, g:i A') }} UTC</time>
        @else
            {{ __('aircraft.no_expiry') }}
        @endif
    </p>

    <x-slot:footer>
        <div class="flex w-full flex-wrap items-center justify-end gap-2">
            @if ($row->canRemove)
                <x-ts-button
                    type="button"
                    sm
                    light
                    data-prompt="{{ $row->tourName ? __('airside.bids.cancel_leg_prompt', ['tour' => $row->tourName]) : __('airside.bids.cancel_bid_prompt') }}"
                    data-confirm="{{ $row->tourName ? __('airside.bids.cancel_the_tour') : __('airside.bids.cancel_bid') }}"
                    :data-keep="__('airside.bids.keep')"
                    :data-flight="$row->bid->flightId"
                    x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'removeBid', $el.dataset.flight).cancel($el.dataset.keep).send()"
                >{{ __('common.cancel') }}</x-ts-button>
            @endif

            @if ($row->ofpUrl)
                <x-ts-button :href="$row->ofpUrl" wire:navigate sm outline>{{ __('airside.ofp.view') }}</x-ts-button>
            @elseif ($row->canGenerateSimBrief)
                <x-ts-button :href="route('frontend.ofp.planning', ['bid_id' => $row->bid->id])" wire:navigate sm outline>{{ __('airside.ofp.generate') }}</x-ts-button>
            @endif

            <x-render-hook :hook="new \App\Hooks\Slots\SlotBidRowActions($row->bid, $row->flight)" />
        </div>
    </x-slot:footer>
</x-ts-card>
