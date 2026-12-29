<x-vms::layouts.account :title="__('auth.account_suspended')">
    <x-vms::auth.section as="h1" id="suspended_heading" icon="prohibit" :title="__('auth.account_suspended')">
        <p class="text-sm">@lang('auth.suspended_message')</p>

        <x-ts-button block :href="url('/')">{{ __('airside.auth.back_home') }}</x-ts-button>
    </x-vms::auth.section>
</x-vms::layouts.account>
