{{-- My bids. State comes from App\Features\Bids\Livewire\BidList. --}}
@php
    $rows = $this->rows;
    $tours = $this->tours;
    $loose = $this->looseBids;
@endphp

<x-vms::page name="my-bids" :label="__('airside.bids.my_bids')">
    <x-vms::page.header :title="__('airside.bids.my_bids')" :description="__('airside.bids.my_bids_description')">
        <x-slot:links>
            <x-ts-badge light>{{ trans_choice('airside.bids.bid_count', count($rows)) }}</x-ts-badge>
        </x-slot:links>
    </x-vms::page.header>

    @if ($removeError)
        <x-ts-alert color="red" light shadowless role="alert" aria-live="assertive">{{ $removeError }}</x-ts-alert>
    @endif

    @foreach ($tours as $group)
        <section wire:key="tour-{{ $group['id'] }}" class="grid gap-3" aria-labelledby="tour-group-{{ $group['id'] }}">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ts-badge color="primary" light sm>{{ __('bids.tour') }}</x-ts-badge>
                    <h2 id="tour-group-{{ $group['id'] }}" class="text-base font-semibold">{{ $group['name'] }}</h2>
                    <span class="font-mono text-[11px]">{{ trans_choice('airside.tours.leg_count', count($group['rows'])) }}</span>

                    {{-- Cancelling any leg ends the run, so the action belongs to the tour. --}}
                    <x-ts-button
                        type="button"
                        sm
                        light
                        :data-prompt="__('airside.tours.cancel_whole_prompt')"
                        :data-confirm="__('airside.tours.cancel_confirm')"
                        :data-keep="__('airside.tours.keep_flying')"
                        :data-flight="$group['rows'][0]->bid->flightId"
                        x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'removeBid', $el.dataset.flight).cancel($el.dataset.keep).send()"
                    >{{ __('airside.tours.cancel_tour') }}</x-ts-button>
                </div>
                <x-ts-button :href="route('frontend.tours.show', $group['id'])" wire:navigate sm outline>{{ __('airside.tours.tour_overview') }} →</x-ts-button>
            </header>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($group['rows'] as $row)
                    <x-vms::bids.card wire:key="bid-{{ $row->bid->id }}" :row="$row" />
                @endforeach
            </div>
        </section>
    @endforeach

    @if ($loose)
        <section class="grid gap-3" aria-labelledby="loose-bids-heading">
            <header class="flex items-center gap-2">
                <h2 id="loose-bids-heading" class="text-base font-semibold">{{ __('bids.title') }}</h2>
                <span class="font-mono text-[11px]">{{ __('airside.bids.expiring_first') }}</span>
            </header>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($loose as $row)
                    <x-vms::bids.card wire:key="bid-{{ $row->bid->id }}" :row="$row" />
                @endforeach
            </div>
        </section>
    @endif

    @if (! $rows)
        <x-vms::ui.empty icon="check-circle" :title="__('airside.bids.empty_title')" :description="__('airside.bids.empty_description')">
            <x-slot:actions>
                <x-ts-button :href="route('frontend.flights.index')" wire:navigate light>{{ __('airside.bids.browse_flights') }}</x-ts-button>
            </x-slot:actions>
        </x-vms::ui.empty>
    @endif
</x-vms::page>
