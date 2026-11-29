{{--
    Lines (transaction groups) of one finance category, shown in the "Lines"
    row-action modal of the category table. Each named line narrows the
    ledger; the ungrouped line is plain text, since dispatching a null group
    would clear the ledger's group filter instead of narrowing it.

    Expects: $category (FinanceCategory), $currency (string),
             $lines (Collection of rows with transaction_group, sum_credits, sum_debits).
--}}
<div class="table-wrap">
    <table class="tbl">
        <thead>
            <tr>
                <th scope="col">{{ __('filament.finances.group') }}</th>
                <th scope="col" class="r">{{ __('common.credit') }}</th>
                <th scope="col" class="r">{{ __('common.debit') }}</th>
                <th scope="col" class="r">{{ __('common.net') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                @php($net = (int) $line->sum_credits - (int) $line->sum_debits)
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
                    <td class="r fi-finance-money {{ $net >= 0 ? 'text-ok' : 'text-bad' }}">{{ money($net, $currency)->format() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">{{ __('filament.finances.no_lines') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
