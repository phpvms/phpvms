{{-- The profile's Security card: two-factor authentication and passkeys. $security is a App\Features\Profile\SecuritySection (ProfileServiceProvider); the forms post to Fortify. --}}
@if (isset($security) && $security->isVisible())
    <x-ts-card id="security" :aria-label="__('security.title')">
        <x-slot:header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="grid gap-0.5"><h2 class="text-sm font-semibold">{{ __('security.title') }}</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ __('security.description') }}</p></div>
                @unless ($security->passwordConfirmed)
                    <x-ts-button sm outline href="{{ route('frontend.profile.security') }}">{{ __('security.manage') }}</x-ts-button>
                @endunless
            </div>
        </x-slot:header>

        <div class="grid gap-6">
            @if (is_string(session('status')) && trans()->has('security.status.'.session('status')))
                <x-ts-alert color="green" light shadowless role="status">{{ __('security.status.'.session('status')) }}</x-ts-alert>
            @endif

            @unless ($security->passwordConfirmed)
                <p class="text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.confirm_to_manage') }}</p>
            @endunless

            @if ($security->twoFactorAvailable || $security->twoFactorEnabled || $security->twoFactorPending)
                <section class="grid gap-3" aria-labelledby="security-two-factor">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 id="security-two-factor" class="text-[13px] font-semibold">{{ __('security.two_factor.title') }}</h3>
                        <x-ts-badge :color="$security->twoFactorEnabled ? 'green' : 'slate'" light :text="__($security->twoFactorEnabled ? 'security.two_factor.on' : 'security.two_factor.off')" />
                    </div>
                    <p class="text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.two_factor.description') }}</p>

                    @if ($security->passwordConfirmed)
                        @if ($security->twoFactorEnabled)
                            <details class="grid gap-2">
                                <summary class="cursor-pointer text-[13px] font-medium">{{ __('security.two_factor.recovery_codes') }}</summary>
                                <p class="mt-2 text-xs text-dark-500 dark:text-dark-400">{{ __('security.two_factor.recovery_codes_help') }}</p>
                                <ul class="mt-2 grid grid-cols-2 gap-1 rounded-md p-3 font-mono text-[13px]">
                                    @foreach ($security->recoveryCodes as $recoveryCode)
                                        <li>{{ $recoveryCode }}</li>
                                    @endforeach
                                </ul>
                                <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mt-2">
                                    @csrf
                                    <x-ts-button sm outline submit>{{ __('security.two_factor.regenerate') }}</x-ts-button>
                                </form>
                            </details>

                            <form method="post" action="{{ route('two-factor.disable') }}">
                                @csrf
                                @method('DELETE')
                                <x-ts-button sm outline color="red" submit>{{ __('security.two_factor.disable') }}</x-ts-button>
                            </form>
                        @elseif ($security->twoFactorPending)
                            <p class="text-[13px]">{{ __('security.two_factor.setup') }}</p>
                            <div class="w-fit rounded-md bg-white p-3">{!! $security->qrCodeSvg !!}</div>
                            <p class="text-[13px]">{{ __('security.two_factor.setup_key') }}: <code class="font-mono">{{ $security->setupKey }}</code></p>

                            <form method="post" action="{{ route('two-factor.confirm') }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="grid gap-1">
                                    <x-ts-input :label="__('security.two_factor.code')" name="code" id="two-factor-code" type="text" inputmode="numeric" autocomplete="one-time-code" required />
                                </div>
                                <x-ts-button submit>{{ __('security.two_factor.confirm') }}</x-ts-button>
                            </form>
                            @if ($errors->confirmTwoFactorAuthentication->has('code'))
                                <p class="text-[13px] text-red-600 dark:text-red-400" role="alert">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</p>
                            @endif

                            <form method="post" action="{{ route('two-factor.disable') }}">
                                @csrf
                                @method('DELETE')
                                <x-ts-button sm flat submit>{{ __('security.two_factor.cancel') }}</x-ts-button>
                            </form>
                        @elseif ($security->twoFactorAvailable)
                            <form method="post" action="{{ route('two-factor.enable') }}">
                                @csrf
                                <x-ts-button sm submit>{{ __('security.two_factor.enable') }}</x-ts-button>
                            </form>
                        @endif
                    @endif
                </section>
            @endif

            @if ($security->passkeysAvailable || $security->passkeys->isNotEmpty())
                <section class="grid gap-3" aria-labelledby="security-passkeys">
                    <h3 id="security-passkeys" class="text-[13px] font-semibold">{{ __('security.passkeys.title') }}</h3>
                    <p class="text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.passkeys.description') }}</p>

                    <ul class="grid gap-3">
                        @forelse ($security->passkeys as $passkey)
                            <li class="flex flex-wrap items-center justify-between gap-3">
                                <div class="grid gap-0.5">
                                    <span class="text-[13px] font-medium">{{ $passkey->name }}</span>
                                    <span class="text-xs text-dark-500 dark:text-dark-400">
                                        {{ __('security.passkeys.added_on', ['date' => $passkey->created_at?->toFormattedDateString()]) }}
                                        @if ($passkey->last_used_at)
                                            &middot; {{ __('security.passkeys.last_used', ['date' => $passkey->last_used_at->diffForHumans()]) }}
                                        @endif
                                    </span>
                                </div>

                                @if ($security->passwordConfirmed)
                                    <form method="post" action="{{ route('passkey.destroy', $passkey) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-ts-button sm outline color="red" submit>{{ __('security.passkeys.remove') }}</x-ts-button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.passkeys.none') }}</li>
                        @endforelse
                    </ul>

                    @if ($security->passwordConfirmed && $security->passkeysAvailable)
                        <div class="grid gap-2" data-passkeys>
                            <form class="flex flex-wrap items-end gap-2" data-passkey-register data-passkey-supported hidden
                                  data-options-url="{{ route('passkey.registration-options') }}"
                                  data-submit-url="{{ route('passkey.store') }}"
                                  data-confirm-url="{{ route('frontend.profile.security') }}"
                                  data-success-url="{{ route('frontend.profile.index') }}#security"
                                  data-error-message="{{ __('security.passkeys.failed') }}">
                                <div class="grid gap-1">
                                    <x-ts-input :label="__('security.passkeys.name')" name="name" id="passkey-name" type="text" :placeholder="__('security.passkeys.name_placeholder')" maxlength="255" required />
                                </div>
                                <x-ts-button submit icon="phosphor.fingerprint.light">{{ __('security.passkeys.add') }}</x-ts-button>
                            </form>
                            <p class="text-[13px] text-red-600 dark:text-red-400" role="alert" data-passkey-error hidden></p>
                        </div>
                        @airsideVite('resources/js/islands/passkeys.ts')
                    @endif
                </section>
            @endif
        </div>
    </x-ts-card>
@endif
