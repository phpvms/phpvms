@if (setting('general.disable_registrations', false))
    <x-filament::callout color="warning" icon="heroicon-o-no-symbol" class="mb-6">
        <x-slot name="description">
            {{ __('filament.dashboard.registrations_off') }}
        </x-slot>
    </x-filament::callout>
@endif
