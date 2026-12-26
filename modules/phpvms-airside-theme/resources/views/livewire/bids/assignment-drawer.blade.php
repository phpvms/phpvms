{{-- The flight assignment (bid) drawer. State comes from App\Features\Bids\Livewire\AssignmentDrawer. --}}
@php
    $payload = in_array($state, ['selecting', 'overview'], true) ? $this->dispatchPayload : null;
    $selection = $payload['selection'] ?? null;
    $policy = $payload['policy'] ?? null;
    $flight = $payload['flight'] ?? null;
    $subfleets = $payload['subfleets'] ?? collect();
    $aircraft = $state === 'selecting' && $subfleetId !== null ? $this->aircraftList : [];
@endphp

<x-vms::ui.drawer name="assignment" :title="__('airside.bids.flight_bid')" event="assignment-drawer" subject="flightId" wire:model="open">
    <x-slot:header>
        @if ($flight)
            <x-vms::flights.ident
                size="lg"
                :callsign="$flight->summary->callsign"
                :dpt="$flight->summary->dpt"
                :arr="$flight->summary->arr"
                :airline="$flight->summary->airline?->name"
                :logo="$flight->summary->airline?->logo"
                :aircraft="$selection?->aircraft ? $selection->aircraft->registration.' · '.$selection->aircraft->icaoType : null"
            />
        @else
            <span>{{ __('airside.flights.loading_flight') }}</span>
        @endif
    </x-slot:header>

    <section class="grid gap-4" aria-label="{{ __('airside.bids.flight_bid') }}">
        <div x-show="opening" x-cloak class="grid gap-2 py-6">
            <div class="inline-flex min-w-0 items-center" role="status" aria-live="polite" aria-label="{{ __('airside.bids.loading_policy') }}"><x-ts-spinner sm :text="__('airside.bids.loading_policy')" /></div>
            <p class="text-[13px]">{{ __('airside.bids.checking_availability') }}</p>
        </div>

        <div x-show="! opening" class="grid gap-4">
            @if ($state === 'error')
                <div class="grid gap-2 py-4" role="alert">
                    <strong>{{ __('airside.flights.data_unavailable') }}</strong>
                    <p class="text-[13px]">{{ $failureMessage }}</p>
                    <div><x-ts-button type="button" sm wire:click="load">{{ __('airside.bids.try_again') }}</x-ts-button></div>
                </div>
            @elseif ($state === 'overview' && $selection)
                <div class="grid gap-4" aria-live="polite">
                    <dl class="m-0 grid grid-cols-2 gap-4">
                        <div class="min-w-0"><dt class="text-[9px] uppercase tracking-wider">{{ __('airside.flights.scheduled_departure') }}</dt><dd class="mt-0.5 break-words text-[11px]">{{ $selection->flight->scheduledDeparture ?? __('airside.flights.not_scheduled') }}</dd></div>
                        <div class="min-w-0"><dt class="text-[9px] uppercase tracking-wider">{{ __('airside.flights.scheduled_arrival') }}</dt><dd class="mt-0.5 break-words text-[11px]">{{ $selection->flight->scheduledArrival ?? __('airside.flights.not_scheduled') }}</dd></div>
                        <div class="min-w-0"><dt class="text-[9px] uppercase tracking-wider">{{ __('flights.route') }}</dt><dd class="mt-0.5 break-words text-[11px]">{{ $selection->flight->route ?? __('airside.flights.route_not_published') }}</dd></div>
                        <div class="min-w-0"><dt class="text-[9px] uppercase tracking-wider">{{ __('pireps.block') }}</dt><dd class="mt-0.5 break-words text-[11px]">{{ $selection->flight->summary->blockTime ?? '—' }}</dd></div>
                        <div class="min-w-0"><dt class="text-[9px] uppercase tracking-wider">{{ __('airside.bids.reservation') }}</dt><dd class="mt-0.5 break-words text-[11px]">{{ $selection->aircraftReserved ? __('airside.bids.reservation_exclusive') : ($selection->aircraft ? __('airside.bids.reservation_preference') : __('airside.bids.reservation_flight_only')) }}</dd></div>
                        <div class="min-w-0">
                            <dt class="text-[9px] uppercase tracking-wider">{{ __('common.expires') }}</dt>
                            <dd class="mt-0.5 break-words text-[11px]">
                                @if ($selection->expiresAt)
                                    @php($expires = \Illuminate\Support\Carbon::parse($selection->expiresAt)->utc())
                                    <time datetime="{{ $expires->toIso8601String() }}" x-data x-text="new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date($el.dateTime))">{{ $expires->format('M j, Y, g:i A') }} UTC</time>
                                @else
                                    {{ __('airside.bids.does_not_expire') }}
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($selection->bid->aircraftReleased)
                        <x-ts-alert color="amber" light shadowless role="status">{{ __('airside.bids.aircraft_released') }}</x-ts-alert>
                    @endif

                    <x-vms::bids.aircraft-card :label="__('common.aircraft')" :aircraft="$selection->aircraft" />

                    <div class="flex flex-wrap items-center gap-2">
                        <x-render-hook :hook="new \App\Hooks\Slots\SlotBidDrawerActions($selection->bid, $selection)" />
                        @if ($selection->ofpGenerated && $selection->ofpUrl)
                            <x-ts-button :href="$selection->ofpUrl" wire:navigate>{{ __('airside.ofp.view') }}</x-ts-button>
                        @elseif ($selection->policy->simbriefEnabled && $selection->ofpPlanningUrl)
                            <x-ts-button :href="$selection->ofpPlanningUrl" wire:navigate>{{ __('airside.ofp.generate') }}</x-ts-button>
                        @endif
                    </div>
                </div>
            @elseif ($state === 'selecting' && $payload)
                <form class="grid gap-4" wire:submit="submit">
                    <section class="rounded-md px-4 py-3" aria-label="{{ __('airside.flights.selected_flight') }}">
                        <dl class="m-0 grid grid-cols-3 gap-3 text-center">
                            <div><dt class="text-[9px] uppercase tracking-wider">{{ __('common.departure') }}</dt><dd class="mt-0.5 text-[11px]">{{ $flight->scheduledDeparture ?? __('airside.flights.not_scheduled') }}</dd></div>
                            <div><dt class="text-[9px] uppercase tracking-wider">{{ __('common.arrival') }}</dt><dd class="mt-0.5 text-[11px]">{{ $flight->scheduledArrival ?? __('airside.flights.not_scheduled') }}</dd></div>
                            <div><dt class="text-[9px] uppercase tracking-wider">{{ __('pireps.block') }}</dt><dd class="mt-0.5 text-[11px]">{{ $flight->summary->blockTime ?? '—' }}</dd></div>
                        </dl>
                    </section>

                    @if ($failureMessage)
                        <x-ts-alert color="red" light shadowless role="alert" data-failure="{{ $failureType }}">{{ $failureMessage }}</x-ts-alert>
                    @endif

                    <x-vms::bids.aircraft-selection
                        :subfleets="$subfleets"
                        :aircraft="$aircraft"
                        :subfleet-id="$subfleetId"
                        :aircraft-id="$aircraftId"
                        :editing-subfleet="$editingSubfleet"
                        :editing-aircraft="$editingAircraft"
                        :required="$policy->aircraftRequired"
                    />

                    <p class="text-xs">
                        {{ $policy->aircraftRequired
                            ? __('airside.bids.exclusive_note')
                            : __('airside.bids.preference_note') }}
                    </p>

                    <div class="flex justify-end gap-2">
                        <x-ts-button type="button" light wire:click="close" wire:loading.attr="disabled" wire:target="submit">{{ __('common.cancel') }}</x-ts-button>
                        <x-ts-button submit wire:loading.attr="disabled" wire:target="submit" :disabled="$policy->aircraftRequired && $aircraftId === null">
                            <span wire:loading.remove wire:target="submit">{{ __('airside.bids.select') }}</span>
                            <span wire:loading wire:target="submit">{{ __('airside.bids.confirming') }}</span>
                        </x-ts-button>
                    </div>
                    <p class="m-0 text-xs" aria-live="polite" wire:loading wire:target="submit">{{ __('airside.bids.revalidating') }}</p>
                </form>
            @endif
        </div>
    </section>
</x-vms::ui.drawer>
