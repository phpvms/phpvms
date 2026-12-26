@if ($awards->count() > 0)
    <div class="vms-widget">
        <x-ts-table compact :rows="$awards" :headers="[
            ['index' => 'ident', 'label' => __('airside.awards.ident')],
            ['index' => 'name', 'label' => __('common.name')],
            ['index' => 'award', 'label' => __('airside.awards.award')],
            ['index' => 'created_at', 'label' => __('airside.awards.date')],
        ]">
            @interact('column_ident', $a)
                <span class="font-mono">{{ $a->user?->ident }}</span>
            @endinteract
            @interact('column_name', $a)
                {{ $a->user?->name_private }}
            @endinteract
            @interact('column_award', $a)
                {{ $a->award?->name }}
            @endinteract
            @interact('column_created_at', $a)
                <span class="font-mono">{{ $a->created_at->format('d.M.Y H:i') }}</span>
            @endinteract
        </x-ts-table>
    </div>
@endif
