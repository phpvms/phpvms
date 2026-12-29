@php($canUsePasskey = setting('authentication.passkeys_enabled', false) && auth()->user()?->hasPasskeysEnabled())

<x-vms::layouts.account :title="__('security.confirm_password.title')">
    <x-vms::auth.section as="h1" id="confirm_heading" icon="lock-key" :title="__('security.confirm_password.title')" :description="__('security.confirm_password.description')">
        <form method="post" action="{{ route('password.confirm.store') }}" class="grid gap-4">
            @csrf

            <div class="grid gap-1">
                <x-ts-password icon="phosphor.lock-simple.light" :label="__('auth.password')" name="password" id="password" invalidate autocomplete="current-password" required autofocus />

                @error('password')
                    <div role="alert"><x-ts-error property="password" /></div>
                @enderror
            </div>

            <x-ts-button submit block>{{ __('security.confirm_password.submit') }}</x-ts-button>
        </form>

        @if ($canUsePasskey)
            <div class="grid gap-2" data-passkeys data-passkey-supported hidden>
                <x-ts-button block color="secondary" outline icon="phosphor.fingerprint.light" data-passkey-confirm data-options-url="{{ route('passkey.confirm-options') }}" data-submit-url="{{ route('passkey.confirm') }}" data-error-message="{{ __('security.passkeys.failed') }}">
                    {{ __('security.confirm_password.with_passkey') }}
                </x-ts-button>
                <p class="text-[13px] text-red-600 dark:text-red-400" role="alert" data-passkey-error hidden></p>
            </div>
        @endif
    </x-vms::auth.section>

    @if ($canUsePasskey)
        <x-slot:scripts>
            @airsideVite('resources/js/islands/passkeys.ts')
        </x-slot:scripts>
    @endif
</x-vms::layouts.account>
