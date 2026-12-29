@extends('app')

@section('title', __('ui.nav_logbook'))

@section('content')
    @php
        // Ledger sections by the month a PIREP was filed; unfiled ones (in progress, drafts) get their own section.
        $months = collect($pireps)->groupBy(
            fn ($pirep): string => $pirep->submittedAt ? \Illuminate\Support\Carbon::parse($pirep->submittedAt)->format('F Y') : __('airside.pireps.not_filed_yet')
        );
    @endphp
    <x-vms::page name="logbook" :label="__('ui.nav_logbook')">
        <x-vms::page.header :title="__('ui.nav_logbook')">
            <x-slot:links>
                <span class="tabular-nums">{{ trans_choice('airside.pireps.flight_count', $pagination['total'], ['count' => number_format($pagination['total'])]) }}</span>
            </x-slot:links>
        </x-vms::page.header>

        @if ($months->isNotEmpty())
            <div class="vms-logbook-ledger overflow-clip">
                <div class="vms-logbook-head vms-logbook-cols hidden gap-x-4 px-5 py-2.5 text-[11px] font-semibold tracking-wide uppercase md:grid" aria-hidden="true">
                    <span>{{ __('common.date') }}</span>
                    <span>{{ trans_choice('common.flight', 1) }}</span>
                    <span>{{ __('flights.route') }}</span>
                    <span class="text-right">{{ __('airside.pireps.time') }}</span>
                    <span class="text-right">{{ __('pireps.score') }}</span>
                    <span class="text-center">{{ __('common.status') }}</span>
                </div>

                @foreach ($months as $month => $entries)
                    <section aria-labelledby="logbook-month-{{ $loop->index }}">
                        <h2 id="logbook-month-{{ $loop->index }}" class="vms-logbook-month m-0 flex items-baseline justify-between gap-3 px-4 py-2 text-[13px] font-semibold sm:px-5">
                            {{ $month }}
                            <span class="text-xs font-medium tabular-nums">{{ trans_choice('airside.pireps.flight_count', $entries->count()) }}</span>
                        </h2>
                        <ul class="m-0 list-none p-0" role="list">
                            @foreach ($entries as $pirep)
                                <li wire:key="pirep-{{ $pirep->id }}">
                                    <x-vms::pireps.card :pirep="$pirep" />
                                    <div class="vms-logbook-row-line flex items-center gap-2 px-4 pb-3 not-has-[*]:hidden sm:px-5">
                                        <x-render-hook :hook="new \App\Hooks\Slots\SlotPirepRow(\App\Hooks\Slots\SlotPirepRow::LINE, $pirep)" />
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @else
            <x-vms::ui.empty icon="notebook" :title="__('airside.pireps.empty_title')" :description="__('airside.pireps.empty_description')" />
        @endif

        <x-vms::pireps.pagination :current-page="$pagination['currentPage']" :last-page="$pagination['lastPage']" />
    </x-vms::page>
@endsection
