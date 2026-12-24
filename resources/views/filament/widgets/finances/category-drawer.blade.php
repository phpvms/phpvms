{{--
    One finance category in one currency, shown in the category table's
    branded drawer: its period totals, then its lines (transaction groups).
    Each named line narrows the ledger; the ungrouped line is plain text,
    since dispatching a null group would clear the ledger's group filter
    instead of narrowing it.

    Expects: $category (FinanceCategory), $currency (string),
             $credits / $debits (int, the category totals in subunits),
             $lines (Collection of rows with transaction_group, sum_credits, sum_debits).
--}}
@php($net = $credits - $debits)
<dl class="finance-drawer-totals" aria-label="{{ $category->getLabel() }}">
    <div>
        <dt>{{ __('common.credit') }}</dt>
        <dd class="fi-finance-money">{{ money($credits, $currency)->format() }}</dd>
    </div>
    <div>
        <dt>{{ __('common.debit') }}</dt>
        <dd class="fi-finance-money">{{ money($debits, $currency)->format() }}</dd>
    </div>
    <div class="finance-drawer-totals__net">
        <dt>{{ __('common.net') }}</dt>
        <dd class="fi-finance-money {{ $net >= 0 ? 'text-ok' : 'text-bad' }}">{{ money($net, $currency)->format() }}</dd>
    </div>
</dl>

<div class="table-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th scope="col">{{ __('filament.finances.group') }}</th>
                <th scope="col" class="r">{{ __('common.credit') }}</th>
                <th scope="col" class="r">{{ __('common.debit') }}</th>
                <th scope="col" class="r">{{ __('common.net') }}</th>
                <th scope="col" class="r">{{ __('filament.finances.share_of_category_debits') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                @php($lineNet = (int) $line->sum_credits - (int) $line->sum_debits)
                <tr>
                    <td>
                        @if ($line->transaction_group === null)
                            —
                        @else
                            <button
                                type="button"
                                class="chip chip--plain"
                                wire:click="filterToGroup(@js($category->value), @js($line->transaction_group))"
                            >{{ $line->transaction_group }}</button>
                        @endif
                    </td>
                    <td class="r fi-finance-money">{{ money((int) $line->sum_credits, $currency)->format() }}</td>
                    <td class="r fi-finance-money">{{ money((int) $line->sum_debits, $currency)->format() }}</td>
                    <td class="r fi-finance-money {{ $lineNet >= 0 ? 'text-ok' : 'text-bad' }}">{{ money($lineNet, $currency)->format() }}</td>
                    <td class="r fi-finance-money">{{ $debits > 0 ? number_format((int) $line->sum_debits / $debits * 100, 1).'%' : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('filament.finances.no_lines') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
