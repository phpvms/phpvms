@php($passkeysEnabled = (bool) setting('authentication.passkeys_enabled', false))

<x-vms::layouts.account :title="__('common.login')">
    <x-vms::auth.section as="h1" id="login_heading" icon="sign-in" :title="__('common.login')" :description="__('airside.auth.login_hint')">
        @if (session('status'))
            <x-ts-alert color="green" light shadowless role="status">{{ session('status') }}</x-ts-alert>
        @endif

        {{-- A second POST finds the return address used up. pageshow: Back restores this page as it was left. --}}
        <form method="post" action="{{ url('/login') }}" onsubmit="if (this.sent) return false; this.sent = true; window.addEventListener('pageshow', () => this.sent = false, { once: true })" class="grid gap-4" @if ($passkeysEnabled) data-passkey-autofill data-remember="#remember" data-options-url="{{ route('passkey.login-options') }}" data-submit-url="{{ route('passkey.login') }}" data-error-message="{{ __('security.passkeys.failed') }}" @endif>
            @csrf

            <div class="grid gap-1">
                <x-ts-input :label="__('common.email').' '.__('common.or').' '.__('common.pilot_id')" name="email" id="email" type="text" icon="phosphor.user.light" :value="old('email')" invalidate :autocomplete="$passkeysEnabled ? 'username webauthn' : 'username'" required autofocus />

                @error('email')
                    <div role="alert"><x-ts-error property="email" /></div>
                @enderror
            </div>

            <div class="grid gap-1">
                <x-ts-password :label="__('auth.password')" name="password" id="password" icon="phosphor.lock-simple.light" invalidate autocomplete="current-password" required />

                @error('password')
                    <div role="alert"><x-ts-error property="password" /></div>
                @enderror
            </div>

            <x-ts-checkbox name="remember" id="remember" :checked="(bool) old('remember')" :label="__('auth.remember_me')" />

            <x-ts-button submit block>{{ __('common.login') }}</x-ts-button>
        </form>

        @if ($passkeysEnabled)
            <div class="grid gap-2" data-passkeys data-passkey-supported hidden>
                <x-ts-button block color="secondary" outline icon="phosphor.fingerprint.light" data-passkey-login data-remember="#remember" data-options-url="{{ route('passkey.login-options') }}" data-submit-url="{{ route('passkey.login') }}" data-error-message="{{ __('security.passkeys.failed') }}">
                    {{ __('security.passkeys.sign_in') }}
                </x-ts-button>
                <p class="text-[13px] text-red-600 dark:text-red-400" role="alert" data-passkey-error hidden></p>
            </div>
        @endif

        @include('auth.oauth-connections', ['surface' => 'login'])

        <x-render-hook :hook="new \App\Hooks\Slots\SlotAuthForm(\App\Hooks\Slots\SlotAuthForm::LOGIN)" />
    </x-vms::auth.section>

    <x-slot:footer>
        <a href="{{ url('/register') }}" wire:navigate>{{ __('auth.create_account') }}</a>
        <a href="{{ url('/password/reset') }}" wire:navigate>{{ __('auth.forgot_password') }}?</a>
    </x-slot:footer>

    @if ($passkeysEnabled)
        <x-slot:scripts>
            @airsideVite('resources/js/islands/passkeys.ts')
        </x-slot:scripts>
    @endif
</x-vms::layouts.account>
