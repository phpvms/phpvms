<x-vms::layouts.account :title="__('auth.reset_password')">
    <x-vms::auth.section as="h1" id="reset_heading" icon="lock-key" :title="__('auth.reset_password')" :description="__('airside.auth.reset_hint')">
        <form method="post" action="{{ url('/password/reset') }}" class="grid gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />

            <div class="grid gap-1">
                <x-ts-input :label="__('auth.email_address')" name="email" id="email" type="email" icon="phosphor.envelope-simple.light" :value="$email ?? old('email')" invalidate autocomplete="email" required autofocus />

                @error('email')
                    <div role="alert"><x-ts-error property="email" /></div>
                @enderror
            </div>
            <div class="grid gap-1">
                <x-ts-password icon="phosphor.lock-simple.light" :label="__('auth.password')" name="password" id="password" invalidate autocomplete="new-password" required />

                @error('password')
                    <div role="alert"><x-ts-error property="password" /></div>
                @enderror
            </div>
            <div class="grid gap-1">
                <x-ts-password icon="phosphor.lock-simple.light" :label="__('passwords.confirm')" name="password_confirmation" id="password_confirmation" invalidate autocomplete="new-password" required />

                @error('password_confirmation')
                    <div role="alert"><x-ts-error property="password_confirmation" /></div>
                @enderror
            </div>

            <x-ts-button submit block>{{ __('auth.reset_password') }}</x-ts-button>
        </form>
    </x-vms::auth.section>
</x-vms::layouts.account>
