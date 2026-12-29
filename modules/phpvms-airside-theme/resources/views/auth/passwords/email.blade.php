<x-vms::layouts.account :title="__('auth.forgot_password')">
    <x-vms::auth.section as="h1" id="forgot_heading" icon="key" :title="__('auth.forgot_password')" :description="__('airside.auth.forgot_hint')">
        @if (session('status'))
            <x-ts-alert color="green" light shadowless role="status">{{ session('status') }}</x-ts-alert>
        @endif

        <form method="POST" action="{{ url('/password/email') }}" class="grid gap-4">
            @csrf

            <div class="grid gap-1">
                <x-ts-input :label="__('auth.email_address')" name="email" id="email" type="email" icon="phosphor.envelope-simple.light" :value="old('email')" invalidate autocomplete="email" required autofocus />

                @error('email')
                    <div role="alert"><x-ts-error property="email" /></div>
                @enderror
            </div>

            <x-ts-button submit block>{{ __('auth.send_reset_link') }}</x-ts-button>
        </form>
    </x-vms::auth.section>

    <x-slot:footer>
        <a href="{{ url('/login') }}" wire:navigate>{{ __('common.login') }}</a>
    </x-slot:footer>
</x-vms::layouts.account>
