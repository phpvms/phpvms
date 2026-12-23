{{-- The profile's Security section (a card of rows): two-factor authentication and passkeys. $security is a App\Features\Profile\SecuritySection (ProfileServiceProvider); the forms post to Fortify. --}}
<div @class(['hidden' => ! (isset($security) && $security->isVisible())])>
@if (isset($security) && $security->isVisible())
    <x-vms::form.section id="security" :title="__('security.title')">
        @unless ($security->passwordConfirmed)
            <x-slot:actions>
                <x-ts-button sm outline href="{{ route('frontend.profile.security') }}">{{ __('security.manage') }}</x-ts-button>
            </x-slot:actions>
        @endunless

        @if (is_string(session('status')) && trans()->has('security.status.'.session('status')))
            <div class="px-5 py-4"><x-ts-alert color="green" light shadowless role="status">{{ __('security.status.'.session('status')) }}</x-ts-alert></div>
        @endif

        @unless ($security->passwordConfirmed)
            <p class="m-0 px-5 py-3.5 text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.confirm_to_manage') }}</p>
        @endunless

        @if ($security->twoFactorAvailable || $security->twoFactorEnabled || $security->twoFactorPending)
            <section class="grid gap-3 px-5 py-4" aria-labelledby="security-two-factor">
                <div class="grid gap-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 id="security-two-factor" class="m-0 text-sm font-medium">{{ __('security.two_factor.title') }}</h3>
                        <x-ts-badge :color="$security->twoFactorEnabled ? 'green' : 'slate'" light :text="__($security->twoFactorEnabled ? 'security.two_factor.on' : 'security.two_factor.off')" />
                    </div>
                    <p class="m-0 text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.two_factor.description') }}</p>
                </div>

                @if ($security->passwordConfirmed)
                    @if ($security->twoFactorEnabled)
                        <details class="grid gap-2">
                            <summary class="cursor-pointer text-[13px] font-medium">{{ __('security.two_factor.recovery_codes') }}</summary>
                            <p class="mt-2 text-xs text-dark-500 dark:text-dark-400">{{ __('security.two_factor.recovery_codes_help') }}</p>
                            <ul class="mt-2 grid list-none grid-cols-2 gap-1 rounded-md bg-gray-50 p-3 font-mono text-[13px] dark:bg-dark-900/40">
                                @foreach ($security->recoveryCodes as $recoveryCode)
                                    <li>{{ $recoveryCode }}</li>
                                @endforeach
                            </ul>
                            <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}" wire:submit="regenerateRecoveryCodes" class="mt-2">
                                @csrf
                                <x-ts-button sm outline submit>{{ __('security.two_factor.regenerate') }}</x-ts-button>
                            </form>
                        </details>

                        <form method="post" action="{{ route('two-factor.disable') }}" wire:submit="disableTwoFactor">
                            @csrf
                            @method('DELETE')
                            <x-ts-button sm outline color="red" submit>{{ __('security.two_factor.disable') }}</x-ts-button>
                        </form>
                    @elseif ($security->twoFactorPending)
                        <p class="text-[13px]">{{ __('security.two_factor.setup') }}</p>
                        <div class="w-fit rounded-md bg-white p-3">{!! $security->qrCodeSvg !!}</div>
                        <p class="text-[13px]">{{ __('security.two_factor.setup_key') }}: <code class="font-mono">{{ $security->setupKey }}</code></p>

                        <form method="post" action="{{ route('two-factor.confirm') }}" wire:submit="confirmTwoFactor" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <div class="grid gap-1">
                                <x-ts-input :label="__('security.two_factor.code')" name="code" wire:model="code" id="two-factor-code" type="text" inputmode="numeric" autocomplete="one-time-code" required />
                            </div>
                            <x-ts-button submit>{{ __('security.two_factor.confirm') }}</x-ts-button>
                        </form>
                        @if ($errors->confirmTwoFactorAuthentication->has('code'))
                            <p class="text-[13px] text-red-600 dark:text-red-400" role="alert">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</p>
                        @endif

                        <form method="post" action="{{ route('two-factor.disable') }}" wire:submit="disableTwoFactor">
                            @csrf
                            @method('DELETE')
                            <x-ts-button sm flat submit>{{ __('security.two_factor.cancel') }}</x-ts-button>
                        </form>
                    @elseif ($security->twoFactorAvailable)
                        <form method="post" action="{{ route('two-factor.enable') }}" wire:submit="enableTwoFactor" class="justify-self-end">
                            @csrf
                            <x-ts-button sm submit>{{ __('security.two_factor.enable') }}</x-ts-button>
                        </form>
                    @endif
                @endif
            </section>
        @endif

        @if ($security->passkeysAvailable || $security->passkeys->isNotEmpty())
            <section class="grid gap-3 px-5 py-4" aria-labelledby="security-passkeys">
                <div class="grid gap-0.5">
                    <h3 id="security-passkeys" class="m-0 text-sm font-medium">{{ __('security.passkeys.title') }}</h3>
                    <p class="m-0 text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.passkeys.description') }}</p>
                </div>

                <ul class="m-0 grid list-none divide-y divide-gray-200 rounded-(--vms-radius-lg) border border-gray-200 p-0 dark:divide-dark-600 dark:border-dark-600">
                    @forelse ($security->passkeys as $passkey)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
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
                                <form method="post" action="{{ route('passkey.destroy', $passkey) }}" wire:submit="removePasskey({{ $passkey->id }})">
                                    @csrf
                                    @method('DELETE')
                                    <x-ts-button sm outline color="red" submit>{{ __('security.passkeys.remove') }}</x-ts-button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="px-4 py-3 text-[13px] text-dark-500 dark:text-dark-400">{{ __('security.passkeys.none') }}</li>
                    @endforelse
                </ul>

                @if ($security->passwordConfirmed && $security->passkeysAvailable)
                    {{-- The passkeys script owns this markup: a re-render must not hide the form again --}}
                    <div class="grid gap-2" data-passkeys wire:ignore x-on:passkey-registered="$wire.passkeyAdded()">
                        <form class="flex flex-wrap items-end gap-2" data-passkey-register data-passkey-supported hidden
                              data-options-url="{{ route('passkey.registration-options') }}"
                              data-submit-url="{{ route('passkey.store') }}"
                              data-confirm-url="{{ route('frontend.profile.security') }}"
                              data-success-url="{{ route('frontend.profile.index') }}#security"
                              data-success-event="passkey-registered"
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
    </x-vms::form.section>
@endif
</div>
