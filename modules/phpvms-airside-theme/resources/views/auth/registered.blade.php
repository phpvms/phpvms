<x-vms::layouts.account :title="__('auth.registration_submitted')">
    <x-vms::auth.section as="h1" id="registered_heading" icon="check-circle" :title="__('auth.registration_confirmation')">
        <p class="text-sm">@lang('auth.confirmation_message')</p>

        <x-ts-button block :href="url('/')">{{ __('airside.auth.back_home') }}</x-ts-button>
    </x-vms::auth.section>
</x-vms::layouts.account>
