<x-vms::layouts.account :title="__('auth.registration_denied')">
    <x-vms::auth.section as="h1" id="rejected_heading" icon="x-circle" :title="__('auth.registration_denied')">
        <p class="text-sm">@lang('auth.denied_message')</p>

        <x-ts-button block :href="url('/')">{{ __('airside.auth.back_home') }}</x-ts-button>
    </x-vms::auth.section>
</x-vms::layouts.account>
