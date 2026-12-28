{{-- A button, so that keyboard and touch users get the tooltip too --}}
@if ($getRecord()->needs_review)
    <x-filament::icon-button
        color="danger"
        :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::Flag"
        :label="__('pireps.flagged').': '.$getRecord()->review_reason"
        :tooltip="__('pireps.flagged').': '.$getRecord()->review_reason"
    />
@endif
