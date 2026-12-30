<x-vms::layouts.account :title="__('auth.register')" :heading="__('common.register')" :intro="__('airside.register.intro')" x-data="{ accepted: false }">
    @php($options = fn ($list) => collect($list)->map(fn ($label, $value) => compact('label', 'value'))->values())
    @php($fields = 'grid items-start gap-4 sm:grid-cols-2')

    <form id="register-form" method="post" action="{{ url('/register') }}" class="divide-y divide-gray-200 dark:divide-dark-700">
        @csrf

        @if ($invite)
            <input type="hidden" name="invite" value="{{ $invite->id }}" />
            <input type="hidden" name="invite_token" value="{{ base64_encode($invite->token) }}" />
        @endif

        @if ($oauthRegistration)
            <input type="hidden" name="oauth_registration" value="{{ $oauthRegistration }}" />
        @endif

        <x-vms::auth.section id="register_account" icon="user" :title="__('airside.profile.account')" :description="__('airside.register.account_hint')">
            @include('auth.oauth-connections', ['surface' => 'registration'])

            @if ($oauthRegistration)
                <p class="text-sm">{{ __('auth.oauth_complete_registration', ['provider' => $oauthProviderName]) }}</p>
            @endif

            <div class="{{ $fields }}">
                @if ($oauthRegistration)
                    <div class="grid gap-1">
                        <x-ts-label :label="__('auth.full_name')" />
                        <p class="text-sm">{{ old('name') }}</p>
                    </div>

                    <div class="grid gap-1">
                        <x-ts-label :label="__('auth.email_address')" />
                        <p class="text-sm">{{ old('email') }}</p>
                    </div>
                @else
                    <x-ts-input :label="__('auth.full_name')" name="name" id="name" type="text" icon="phosphor.user.light" :value="old('name')" autocomplete="name" />

                    {{-- An invite for one address only works with that address. --}}
                    <x-ts-input :label="__('auth.email_address')" name="email" id="email" type="email" icon="phosphor.envelope-simple.light" :value="$invite?->email ?? old('email')" :readonly="filled($invite?->email)" :hint="filled($invite?->email) ? __('auth.registration.invite_email_hint') : null" autocomplete="email" />

                    <x-ts-password :label="__('auth.password')" name="password" id="password" icon="phosphor.lock-simple.light" autocomplete="new-password" />
                    <x-ts-password :label="__('passwords.confirm')" name="password_confirmation" id="password_confirmation" icon="phosphor.lock-simple.light" autocomplete="new-password" />
                @endif
            </div>
        </x-vms::auth.section>

        <x-vms::auth.section id="register_pilot" icon="plane" :title="trans_choice('common.pilot', 1)" :description="__('airside.register.pilot_hint')">
            <div class="{{ $fields }}">
                {{-- lazy: the package loads only one extra batch on scroll, so render every row. --}}
                <x-ts-select.styled :label="__('common.airline')" name="airline_id" searchable required
                    :lazy="max(10, count($airlines))"
                    :value="old('airline_id', array_key_first($airlines))"
                    x-on:select="$dispatch('airline-changed', { airline: $event.detail.select.value })"
                    :options="$options($airlines)" />

                <x-vms::ui.infinite-select
                    :label="__('airports.home')"
                    name="home_airport_id"
                    :url="url('api/airports/search')"
                    :params="['hubs' => $hubs_only ? 1 : 0, 'airline_id' => $airline_id, 'orderBy' => 'id', 'sortedBy' => 'asc']"
                    value-field="id"
                    label-field="description"
                    :initial="$home_airport"
                    :placeholder="__('airports.home')"
                    x-on:airline-changed.window="{{ $hubs_only ? 1 : 0 }} && changeParams({ airline_id: $event.detail.airline })" />

                <x-ts-select.styled :label="__('common.country')" name="country" searchable required
                    :lazy="max(10, count($countries))"
                    :value="old('country', collect($countries)->keys()->first())"
                    :options="$options($countries)" />

                <x-ts-select.styled :label="__('common.timezone')" name="timezone" searchable required
                    :value="old('timezone', array_key_first(reset($timezones)))"
                    :options="collect($timezones)->map(fn ($zones, $region) => ['label' => $region, 'value' => $options($zones)->all()])->values()" />

                @if (setting('pilots.allow_transfer_hours') === true)
                    <x-ts-input :label="__('auth.transfer_hours')" name="transfer_time" id="transfer_time" type="number" :value="old('transfer_time')" />
                @endif

                @foreach ($userFields ?? [] as $field)
                    <x-ts-input :label="$field->name" :name="'field_'.$field->slug" :id="'field_'.$field->slug" type="text" :value="old('field_'.$field->slug)" />
                @endforeach
            </div>
        </x-vms::auth.section>

        <x-vms::auth.section id="register_terms" icon="file-text" :title="__('toc.title')" :description="__('airside.register.terms_hint')">
            {{-- The checkbox has no alignment prop: keep the box on the label's first line. --}}
            <div class="grid gap-3 [&_label>div]:items-start">
                @include('auth.toc')

                @if ($captcha['enabled'] === true)
                    <div class="grid gap-1.5">
                        <x-ts-label :label="__('auth.fill_captcha')" :error="$errors->has('h-captcha-response')" />
                        <div @class(['h-captcha w-fit', 'rounded-md ring-1 ring-red-500' => $errors->has('h-captcha-response')]) data-sitekey="{{ $captcha['site_key'] }}"></div>
                        <x-ts-error property="h-captcha-response" />
                    </div>
                @endif

                <x-ts-checkbox name="toc_accepted" class="shrink-0" x-model="accepted" :label="__('auth.toc_accept')" />

                <div>
                    <input type="hidden" name="opt_in" value="0" />
                    <x-ts-checkbox name="opt_in" class="shrink-0" value="1" :checked="(bool) old('opt_in')" :label="__('profile.opt-in-descrip')" />
                </div>
            </div>
        </x-vms::auth.section>
    </form>

    <x-slot:footer>
        <div class="grid w-full gap-3 text-center">
            {{-- Outside the form so a render hook can sit in the card without nesting forms. --}}
            <x-ts-button submit block form="register-form" id="register_button" x-bind:disabled="! accepted" disabled>{{ __('auth.register') }}</x-ts-button>

            <p class="text-[13px] text-dark-500 dark:text-dark-400">
                {{ __('auth.have_account') }}
                <a class="font-medium text-primary-600 dark:text-primary-400" href="{{ url('/login') }}" wire:navigate>{{ __('common.login') }}</a>
            </p>

            <x-render-hook :hook="new \App\Hooks\Slots\SlotAuthForm(\App\Hooks\Slots\SlotAuthForm::REGISTER)" />
        </div>
    </x-slot:footer>
    @if ($captcha['enabled'])
        <x-slot:scripts>
            <script src="https://hcaptcha.com/1/api.js" async defer></script>
        </x-slot:scripts>
    @endif
</x-vms::layouts.account>
