@php
    /** @var \App\Models\Pirep $record */
    // Airline books only: the pilot's own journal rows are their income, not airline revenue.
    $summaries = \App\Queries\FinanceReportQuery::pirepSummary($record);
    $currency = setting('units.currency');

    // Amounts are in the currency's subunit (1 for JPY, 1000 for BHD), so money() divides.
    $fmtMoney = fn (int $cents, ?string $code = null): string => money($cents, $code ?? $currency)->format();
@endphp

@foreach ($summaries ?: [$currency => ['credits' => 0, 'debits' => 0, 'net' => 0]] as $rowCurrency => $summary)
    @php
        $marginPct = $summary['credits'] > 0 ? round(($summary['net'] / $summary['credits']) * 100) : null;
    @endphp
    <div class="overview [grid-template-columns:repeat(3,minmax(0,1fr))]" aria-label="{{ __('filament.pirep_view.finance_figures') }}">
        <div class="overview__cell">
            <span class="overview__icon overview__icon--blue">@svg('phosphor-money-light')</span>
            <span class="overview__label">{{ __('common.revenue') }}</span>
            <span class="overview__value">{{ $fmtMoney($summary['credits'], (string) $rowCurrency) }}</span>
            <span class="overview__note">{{ trans_choice('pireps.fare', 2) }}</span>
        </div>
        <div class="overview__cell">
            <span class="overview__icon overview__icon--amber">@svg('phosphor-gas-pump-light')</span>
            <span class="overview__label">{{ __('common.expenses') }}</span>
            <span class="overview__value">{{ $fmtMoney($summary['debits'], (string) $rowCurrency) }}</span>
            <span class="overview__note">{{ trans_choice('pireps.transaction', 2) }}</span>
        </div>
        <div class="overview__cell">
            <span class="overview__icon overview__icon--teal">@svg('phosphor-gauge-light')</span>
            <span class="overview__label">{{ __('common.net') }}</span>
            <span class="overview__value {{ $summary['net'] >= 0 ? 'text-ok' : 'text-bad' }}">{{ $fmtMoney($summary['net'], (string) $rowCurrency) }}</span>
            <span class="overview__note">{{ $marginPct !== null ? __('filament.pirep_view.margin', ['percent' => $marginPct]) : '—' }}</span>
        </div>
    </div>
@endforeach

@if ($record->fares->isNotEmpty())
    <div class="panel__head rounded-none">
        <h2 class="panel__title">@svg('phosphor-ticket-light') {{ trans_choice('pireps.fare', 2) }}</h2>
    </div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ trans_choice('pireps.fare', 1) }}</th>
                    <th scope="col">{{ __('common.code') }}</th>
                    <th scope="col" class="r">{{ __('pireps.count') }}</th>
                    <th scope="col" class="r">{{ __('common.capacity') }}</th>
                    <th scope="col" class="r">{{ __('filament.pirep_view.load') }}</th>
                    <th scope="col" class="r">{{ __('common.price') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->fares as $fare)
                    @php
                        $load = ($fare->capacity ?? 0) > 0 ? round((($fare->count ?? 0) / $fare->capacity) * 100, 1) : null;
                    @endphp
                    <tr>
                        <td class="tbl__primary">{{ $fare->name ?? $fare->code }}</td>
                        <td><span class="id">{{ $fare->code }}</span></td>
                        <td class="r"><span class="id">{{ $fare->count ?? '—' }}</span></td>
                        <td class="r"><span class="id">{{ $fare->capacity ?? '—' }}</span></td>
                        <td class="r"><span class="id">{{ $load !== null ? $load.'%' : '—' }}</span></td>
                        <td class="r"><span class="id">{{ $fare->price !== null ? \Illuminate\Support\Number::currency($fare->price, $currency) : '—' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="panel__head border-t border-line rounded-none">
    <h2 class="panel__title">@svg('phosphor-receipt-light') {{ __('filament.pirep_view.journal_transactions') }} <em>{{ $record->transactions->count() }}</em></h2>
    <div class="panel__tools">
        @if ($this->editPricesAction->isVisible())
            <button type="button" class="ghost-btn" wire:click="mountAction('editPrices')">
                @svg('phosphor-pencil-simple-light') {{ __('filament.finance_prices.edit') }}
            </button>
        @endif
        <button type="button" class="ghost-btn" wire:click="recalculateFinances">
            @svg('phosphor-arrows-clockwise-light') {{ __('filament.recalculate_finances') }}
        </button>
    </div>
</div>
@if ($record->transactions->isNotEmpty())
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('common.memo') }}</th>
                    <th scope="col">{{ __('filament.pirep_view.group') }}</th>
                    <th scope="col" class="r">{{ __('common.credit') }}</th>
                    <th scope="col" class="r">{{ __('common.debit') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->transactions->sortByDesc(fn ($tx): bool => $tx->credit > 0) as $tx)
                    <tr>
                        <td class="tbl__primary">
                            {{ $tx->memo ?? '—' }}
                            @if ($tx->journal?->type === \App\Enums\JournalType::USER)
                                <span class="chip chip--mute chip--plain">{{ __('filament.finances.pilot_side') }}</span>
                            @endif
                        </td>
                        <td>
                            @if (filled($tx->transaction_group))
                                <span class="chip chip--mute chip--plain">{{ $tx->transaction_group }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="r"><span class="id {{ $tx->credit > 0 ? 'text-ok' : 'text-ink-4' }}">{{ $tx->credit > 0 ? '+'.$fmtMoney($tx->credit, $tx->currency) : '—' }}</span></td>
                        <td class="r"><span class="id {{ $tx->debit > 0 ? 'text-bad' : 'text-ink-4' }}">{{ $tx->debit > 0 ? '−'.$fmtMoney($tx->debit, $tx->currency) : '—' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="panel__body panel__body--centred">
        <p class="text-ink-3 text-sm">{{ __('filament.pirep_view.no_transactions') }}</p>
    </div>
@endif
