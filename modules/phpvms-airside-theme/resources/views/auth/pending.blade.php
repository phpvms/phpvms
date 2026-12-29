<x-vms::layouts.account :title="__('auth.registration_pending')">
    <x-vms::auth.section as="h1" id="pending_heading" icon="hourglass" :title="__('auth.registration_pending')">
        <p class="text-sm">@lang('auth.pending_message')</p>

        <x-ts-button block :href="url('/')">{{ __('airside.auth.back_home') }}</x-ts-button>
    </x-vms::auth.section>
</x-vms::layouts.account>
