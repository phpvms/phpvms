@extends('auth.login_layout')
@section('title', __('auth.register'))
@section('card_width', 'max-w-xl')

@section('content')
    <x-vms::auth.card :title="__('common.register')">
        <form method="post" action="{{ url('/register') }}" class="grid gap-4" x-data="{ accepted: false }">
            @csrf

            @include('auth.oauth-connections', ['surface' => 'registration'])

            @if ($oauthRegistration)
                <p class="text-[13px]">{{ __('auth.oauth_complete_registration', ['provider' => $oauthProviderName]) }}</p>

                <div class="grid gap-1">
                    <div class="text-[13px] font-medium">@lang('auth.full_name')</div>
                    <p>{{ old('name') }}</p>
                </div>

                <div class="grid gap-1">
                    <div class="text-[13px] font-medium">@lang('auth.email_address')</div>
                    <p>{{ old('email') }}</p>
                </div>
            @else
                <div class="grid gap-1">
                    <x-ts-input :label="__('auth.full_name')" name="name" id="name" type="text" :value="old('name')" invalidate autocomplete="name" />

                    @error('name')
                        <div role="alert"><x-ts-error property="name" /></div>
                    @enderror
                </div>
                <div class="grid gap-1">
                    <x-ts-input :label="__('auth.email_address')" name="email" id="email" type="email" :value="old('email')" invalidate autocomplete="email" />

                    @error('email')
                        <div role="alert"><x-ts-error property="email" /></div>
                    @enderror
                </div>
            @endif

            <div class="grid gap-1.5">
                <label for="airline_id" class="text-[13px] font-medium">@lang('common.airline')</label>
                <x-ts-select.native name="airline_id" id="airline_id" invalidate>
                    @foreach ($airlines as $airline_id => $airline_label)
                        <option value="{{ $airline_id }}" @selected((string) $airline_id === (string) old('airline_id'))>{{ $airline_label }}</option>
                    @endforeach
                </x-ts-select.native>
                @error('airline_id')
                    <p class="text-xs" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Home airport: type to search; the chosen airport's id is what the form posts. --}}
            @php
                $oldAirportId = (string) old('home_airport_id', '');
                $oldAirportLabel = $oldAirportId !== '' ? (string) \App\Models\Airport::find($oldAirportId)?->description : '';
            @endphp
            <div class="grid gap-1.5" x-data="airsideAirportSearch(@js(url('api/airports/search')), @js((bool) $hubs_only), @js($oldAirportId), @js($oldAirportLabel))" @click.outside="results = []">
                <label for="home_airport_search" class="text-[13px] font-medium">@lang('airports.home')</label>
                <input type="hidden" name="home_airport_id" :value="selected" value="{{ $oldAirportId }}" />
                <div class="relative">
                    <x-ts-input type="search" id="home_airport_search" autocomplete="off" x-model="query" x-on:input="invalidate()" x-on:input.debounce.250ms="search()" x-bind:placeholder="selectedLabel" invalidate />
                    <ul x-show="results.length" x-cloak class="absolute z-10 mt-1 max-h-56 w-full overflow-auto rounded-md text-[13px]">
                        <template x-for="airport in results" :key="airport.id">
                            <li><x-ts-button flat color="slate" class="w-full justify-start! rounded-none! px-3! py-1.5! text-left text-[13px]! font-normal! text-inherit!" x-text="airport.description" x-on:click="choose(airport)" /></li>
                        </template>
                    </ul>
                </div>
                @error('home_airport_id')
                    <p class="text-xs" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="country" class="text-[13px] font-medium">@lang('common.country')</label>
                <x-ts-select.native name="country" id="country" invalidate>
                    @foreach ($countries as $country_id => $country_label)
                        <option value="{{ $country_id }}" @selected((string) $country_id === (string) old('country'))>{{ $country_label }}</option>
                    @endforeach
                </x-ts-select.native>
                @error('country')
                    <p class="text-xs" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-1.5">
                <label for="timezone" class="text-[13px] font-medium">@lang('common.timezone')</label>
                <x-ts-select.native name="timezone" id="timezone" invalidate>
                    @foreach ($timezones as $group_name => $group_timezones)
                        <optgroup label="{{ $group_name }}">
                            @foreach ($group_timezones as $timezone_id => $timezone_label)
                                <option value="{{ $timezone_id }}" @selected((string) $timezone_id === (string) old('timezone'))>{{ $timezone_label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-ts-select.native>
                @error('timezone')
                    <p class="text-xs" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if (setting('pilots.allow_transfer_hours') === true)
                <div class="grid gap-1">
                    <x-ts-input :label="__('auth.transfer_hours')" name="transfer_time" id="transfer_time" type="number" :value="old('transfer_time')" invalidate />

                    @error('transfer_time')
                        <div role="alert"><x-ts-error property="transfer_time" /></div>
                    @enderror
                </div>
            @endif

            @unless ($oauthRegistration)
                <div class="grid gap-1">
                    <x-ts-password :label="__('auth.password')" name="password" id="password" invalidate autocomplete="new-password" />

                    @error('password')
                        <div role="alert"><x-ts-error property="password" /></div>
                    @enderror
                </div>
                <div class="grid gap-1">
                    <x-ts-password :label="__('passwords.confirm')" name="password_confirmation" id="password_confirmation" invalidate autocomplete="new-password" />

                    @error('password_confirmation')
                        <div role="alert"><x-ts-error property="password_confirmation" /></div>
                    @enderror
                </div>
            @endunless

            @foreach ($userFields ?? [] as $field)
                <div class="grid gap-1">
                    <x-ts-input :label="$field->name" :name="'field_'.$field->slug" :id="'field_'.$field->slug" type="text" :value="old('field_'.$field->slug)" invalidate />

                    @error('field_'.$field->slug)
                        <div role="alert"><x-ts-error :property="'field_'.$field->slug" /></div>
                    @enderror
                </div>
            @endforeach

            @if ($captcha['enabled'] === true)
                <div class="grid gap-1.5">
                    <span class="text-[13px] font-medium">@lang('auth.fill_captcha')</span>
                    <div class="h-captcha" data-sitekey="{{ $captcha['site_key'] }}"></div>
                    @error('h-captcha-response')
                        <p class="text-xs" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            @if ($invite)
                <input type="hidden" name="invite" value="{{ $invite->id }}" />
                <input type="hidden" name="invite_token" value="{{ base64_encode($invite->token) }}" />
            @endif

            @if ($oauthRegistration)
                <input type="hidden" name="oauth_registration" value="{{ $oauthRegistration }}" />
            @endif

            @include('auth.toc')

            <x-ts-checkbox name="toc_accepted" x-model="accepted" :label="__('auth.toc_accept')" invalidate />
            @error('toc_accepted')
                <p class="text-xs" role="alert">{{ $message }}</p>
            @enderror

            <div>
                <input type="hidden" name="opt_in" value="0" />
                <x-ts-checkbox name="opt_in" value="1" :checked="(bool) old('opt_in')" :label="__('profile.opt-in-descrip')" invalidate />
            </div>

            <x-ts-button submit block id="register_button" x-bind:disabled="! accepted" disabled>{{ __('auth.register') }}</x-ts-button>
        </form>

        <x-render-hook :hook="new \App\Hooks\Slots\SlotAuthForm(\App\Hooks\Slots\SlotAuthForm::REGISTER)" />
    </x-vms::auth.card>
@endsection

@section('scripts')
    @if ($captcha['enabled'])
        <script src="https://hcaptcha.com/1/api.js" async defer></script>
    @endif
@endsection
