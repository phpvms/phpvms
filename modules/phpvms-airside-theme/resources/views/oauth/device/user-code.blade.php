<x-vms::layouts.account :title="__('oauth.device_title')">
    @if (session('status') === 'authorization-approved')
        <x-vms::auth.section as="h1" id="device_heading" icon="check-circle" :title="__('oauth.device_approved_title')" :description="__('oauth.device_return')" role="status" />
    @elseif (session('status') === 'authorization-denied')
        <x-vms::auth.section as="h1" id="device_heading" icon="x-circle" :title="__('oauth.device_denied_title')" :description="__('oauth.device_return')" role="status" />
    @else
        <x-vms::auth.section as="h1" id="device_heading" icon="plugs-connected" :title="__('oauth.device_title')" :description="__('oauth.device_intro')">
            <form method="get" action="{{ route('passport.device.authorizations.authorize') }}" class="grid gap-4">
                <div class="grid gap-1">
                    <x-ts-input :label="__('common.code')" name="user_code" id="user_code" :value="old('user_code')" invalidate autocomplete="off" autocapitalize="characters" spellcheck="false" required autofocus />

                    {{-- Passport's own message is English only. --}}
                    @error('user_code')
                        <p class="text-[13px] text-red-600 dark:text-red-400" role="alert">{{ __('oauth.device_code_invalid') }}</p>
                    @enderror
                </div>

                <x-ts-button submit block>{{ __('common.continue') }}</x-ts-button>
            </form>
        </x-vms::auth.section>
    @endif
</x-vms::layouts.account>
