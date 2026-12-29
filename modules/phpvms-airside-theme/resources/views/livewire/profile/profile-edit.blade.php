<div>
    {{-- Each group is a titled card of rows: the label and hint on the left, the control on the right. --}}
    @php($avatarUrl = auth()->user()?->resolveAvatarUrl())
    <form wire:submit.prevent class="grid gap-10" enctype="multipart/form-data" aria-label="{{ __('airside.profile.settings_label') }}">
        @if ($part === 'profile')
        <x-vms::form.section id="settings-account" save="account" :title="__('airside.profile.account')" :description="__('airside.profile.account_description')">
            <x-vms::form.field inline class="px-5" :label="__('airside.profile.picture')" for="profile_avatar" error="form.avatar" :hint="__('airside.profile.picture_hint', ['size' => $this->edit->avatarWidth.'x'.$this->edit->avatarHeight])">
                <div class="flex items-center gap-3">
                    <x-ts-avatar :image="$avatarUrl" :text="mb_strtoupper(mb_substr($form->name, 0, 2))" md />
                    <div class="min-w-0 flex-1"><x-ts-input type="file" id="profile_avatar" accept="image/jpeg,image/png" wire:model="form.avatar" invalidate /><p class="text-xs" wire:loading wire:target="form.avatar">{{ __('airside.profile.uploading') }}</p></div>
                </div>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('common.name')" for="profile_name" error="form.name" :hint="__('airside.profile.name_hint')" required>
                <x-ts-input id="profile_name" autocomplete="name" wire:model="form.name" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('common.email')" for="profile_email" error="form.email" :hint="__('airside.profile.email_hint')" required>
                <x-ts-input type="email" id="profile_email" autocomplete="email" wire:model="form.email" invalidate />
            </x-vms::form.field>
        </x-vms::form.section>

        <x-vms::form.section id="settings-airline" save="airline" :title="__('airside.profile.airline_and_location')" :description="__('airside.profile.airline_and_location_description')">
            <x-vms::form.field inline class="px-5" :label="__('common.airline')" for="profile_airline" error="form.airline_id" :hint="__('airside.profile.airline_hint')" required>
                <x-ts-select.native id="profile_airline" wire:model.live="form.airline_id" invalidate>
                    @foreach ($this->edit->airlines as $airline)
                        <option value="{{ $airline->value }}" wire:key="airline-{{ $airline->value }}">{{ $airline->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('airside.profile.home_airport')" for="profile_home_airport" error="form.home_airport_id" :hint="$this->edit->hubsOnly ? __('airside.profile.home_airport_hint_hubs') : __('airside.profile.home_airport_hint')">
                <div class="relative">
                    <div class="flex items-center justify-between gap-2 rounded-md px-3 py-1.5 text-[13px]" data-role="home-airport-selected">
                        <span>{{ $airportLabel === '' ? __('airside.profile.no_home_airport') : $airportLabel }}</span>
                        @if ($form->home_airport_id !== null)
                            <x-ts-button color="secondary" flat xs type="button" wire:click="clearAirport">{{ __('airside.flights.clear') }}</x-ts-button>
                        @endif
                    </div>

                    <div class="mt-1.5"><x-ts-input type="search" id="profile_home_airport" icon="magnifying-glass" autocomplete="off" :placeholder="__('airside.pireps.search_airport')" wire:model.live.debounce.250ms="airportSearch" invalidate /></div>

                    @if (mb_strlen(trim($airportSearch)) >= 2)
                        <ul class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 text-[13px] text-dark-900 shadow-lg dark:border-dark-700 dark:bg-dark-800 dark:text-dark-50" data-role="airport-results">
                            @forelse ($this->airportResults as $airport)
                                <li wire:key="airport-{{ $airport['value'] }}">
                                    <x-ts-button color="secondary" flat sm block type="button" wire:click="chooseAirport('{{ $airport['value'] }}')"><span class="w-full text-left">{{ $airport['label'] }}</span></x-ts-button>
                                </li>
                            @empty
                                <li class="px-3 py-1.5 text-dark-500 dark:text-dark-400">{{ __('airports.no_airports_found') }}</li>
                            @endforelse
                        </ul>
                    @endif
                </div>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('common.country')" for="profile_country" error="form.country" :hint="__('airside.profile.country_hint')">
                <x-ts-select.native id="profile_country" wire:model="form.country" invalidate>
                    @foreach ($this->edit->countries as $country)
                        <option value="{{ $country->value }}" wire:key="country-{{ $country->value }}">{{ $country->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('common.timezone')" for="profile_timezone" error="form.timezone" :hint="__('airside.profile.timezone_hint')">
                <x-ts-select.native id="profile_timezone" wire:model="form.timezone" invalidate>
                    @foreach ($this->edit->timezones as $timezone)
                        <option value="{{ $timezone->value }}" wire:key="timezone-{{ $timezone->value }}">{{ $timezone->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>
        </x-vms::form.section>

        <x-vms::form.section id="settings-integrations" save="integrations" :title="__('airside.profile.integrations')" :description="__('airside.profile.integrations_description')">
            <x-vms::form.field inline class="px-5" :label="__('airside.profile.simbrief_username')" for="profile_simbrief" error="form.simbrief_username" :hint="__('airside.profile.simbrief_username_hint')">
                <x-ts-input id="profile_simbrief" wire:model="form.simbrief_username" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('airside.profile.opt_in')" for="profile_opt_in" error="form.opt_in" :hint="__('airside.profile.opt_in_hint')">
                <div class="justify-self-end"><x-ts-toggle id="profile_opt_in" wire:model="form.opt_in" invalidate /></div>
            </x-vms::form.field>
        </x-vms::form.section>

        @if (count($this->edit->fields))
            <x-vms::form.section id="settings-fields" save="fields" :title="__('airside.profile.additional_details')" :description="__('airside.profile.additional_details_description')">
                @foreach ($this->edit->fields as $field)
                    <x-vms::form.field inline class="px-5" :label="$field->name" :for="'profile_field_'.$field->slug" :error="'form.fields.field_'.$field->slug" :required="$field->required" wire:key="field-{{ $field->slug }}">
                        <x-ts-input :id="'profile_field_'.$field->slug" wire:model="form.fields.field_{{ $field->slug }}" invalidate />
                    </x-vms::form.field>
                @endforeach
            </x-vms::form.section>
        @endif

        @endif

        @if ($part === 'password')
        <x-vms::form.section id="settings-password" save="password" :title="__('airside.profile.change_password')" :description="__('airside.profile.change_password_description')">
            @if (filled(auth()->user()?->getAuthPassword()))
                <x-vms::form.field inline class="px-5" :label="__('profile.currentpassword')" for="profile_current_password" error="form.current_password" :hint="__('airside.profile.current_password_hint')">
                    <x-ts-password id="profile_current_password" autocomplete="current-password" wire:model="form.current_password" invalidate />
                </x-vms::form.field>
            @endif

            <x-vms::form.field inline class="px-5" :label="__('airside.profile.new_password')" for="profile_password" error="form.password" :hint="__('airside.profile.new_password_hint')">
                <x-ts-password id="profile_password" autocomplete="new-password" wire:model="form.password" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" :label="__('airside.profile.confirm_password')" for="profile_password_confirmation" error="form.password_confirmation" :hint="__('airside.profile.confirm_password_hint')">
                <x-ts-password id="profile_password_confirmation" autocomplete="new-password" wire:model="form.password_confirmation" invalidate />
            </x-vms::form.field>
        </x-vms::form.section>
        @endif
    </form>
</div>
