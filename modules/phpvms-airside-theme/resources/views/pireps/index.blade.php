@extends('app')

@section('title', 'Logbook')

@section('content')
    @php
        // Ledger sections by the month a PIREP was filed; unfiled ones (in progress, drafts) get their own section.
        $months = collect($pireps)->groupBy(
            fn ($pirep): string => $pirep->submittedAt ? \Illuminate\Support\Carbon::parse($pirep->submittedAt)->format('F Y') : 'Not filed yet'
        );
    @endphp
    <x-vms::page name="logbook" label="Logbook">
        <x-vms::page.header title="Logbook">
            <x-slot:links>
                <span class="tabular-nums">{{ number_format($pagination['total']) }} {{ \Illuminate\Support\Str::plural('flight', $pagination['total']) }}</span>
            </x-slot:links>
        </x-vms::page.header>

        @if ($months->isNotEmpty())
            <div class="vms-logbook-ledger overflow-clip">
                <div class="vms-logbook-head vms-logbook-cols hidden gap-x-4 px-5 py-2.5 text-[11px] font-semibold tracking-wide uppercase md:grid" aria-hidden="true">
                    <span>Date</span>
                    <span>Flight</span>
                    <span>Route</span>
                    <span class="text-right">Time</span>
                    <span class="text-right">Score</span>
                    <span class="text-right">Status</span>
                </div>

                @foreach ($months as $month => $entries)
                    <section aria-labelledby="logbook-month-{{ $loop->index }}">
                        <h2 id="logbook-month-{{ $loop->index }}" class="vms-logbook-month m-0 flex items-baseline justify-between gap-3 px-4 py-2 text-[13px] font-semibold sm:px-5">
                            {{ $month }}
                            <span class="text-xs font-medium tabular-nums">{{ $entries->count() }} {{ \Illuminate\Support\Str::plural('flight', $entries->count()) }}</span>
                        </h2>
                        <ul class="m-0 list-none p-0" role="list">
                            @foreach ($entries as $pirep)
                                <li wire:key="pirep-{{ $pirep->id }}">
                                    <x-vms::pireps.card :pirep="$pirep" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @else
            <x-vms::ui.empty icon="notebook" title="No PIREPs yet" description="Fly a flight and it will show up in your logbook." />
        @endif

        <x-vms::pireps.pagination :current-page="$pagination['currentPage']" :last-page="$pagination['lastPage']" />
    </x-vms::page>
@endsection
