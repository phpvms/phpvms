<div>
    {{-- Each group is a titled card of rows: the label and hint on the left, the control on the right. --}}
    @php($avatarUrl = auth()->user()?->resolveAvatarUrl())
    <form wire:submit.prevent class="grid gap-10" enctype="multipart/form-data" aria-label="Profile settings">
        @if ($part === 'profile')
        <x-vms::form.section id="settings-account" save="account" title="Account" description="How you appear on your profile and how the airline reaches you.">
            <x-vms::form.field inline class="px-5" label="Profile picture" for="profile_avatar" error="form.avatar" :hint="'JPEG or PNG. Resized to '.$this->edit->avatarWidth.'x'.$this->edit->avatarHeight.'.'">
                <div class="flex items-center gap-3">
                    <x-ts-avatar :image="$avatarUrl" :text="mb_strtoupper(mb_substr($form->name, 0, 2))" md />
                    <div class="min-w-0 flex-1"><x-ts-input type="file" id="profile_avatar" accept="image/jpeg,image/png" wire:model="form.avatar" invalidate /><p class="text-xs" wire:loading wire:target="form.avatar">Uploading…</p></div>
                </div>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Name" for="profile_name" error="form.name" hint="Shown on your profile." required>
                <x-ts-input id="profile_name" autocomplete="name" wire:model="form.name" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Email" for="profile_email" error="form.email" hint="Your contact address." required>
                <x-ts-input type="email" id="profile_email" autocomplete="email" wire:model="form.email" invalidate />
            </x-vms::form.field>
        </x-vms::form.section>

        <x-vms::form.section id="settings-airline" save="airline" title="Airline and location" description="The airline you fly for, your base, and your local time.">
            <x-vms::form.field inline class="px-5" label="Airline" for="profile_airline" error="form.airline_id" hint="The airline you fly for." required>
                <x-ts-select.native id="profile_airline" wire:model="form.airline_id" invalidate>
                    @foreach ($this->edit->airlines as $airline)
                        <option value="{{ $airline->value }}" wire:key="airline-{{ $airline->value }}">{{ $airline->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Home airport" for="profile_home_airport" error="form.home_airport_id" :hint="$this->edit->hubsOnly ? 'Your base. Hubs only.' : 'Your base.'">
                <div class="relative">
                    <div class="flex items-center justify-between gap-2 rounded-md px-3 py-1.5 text-[13px]" data-role="home-airport-selected">
                        <span>{{ $airportLabel === '' ? 'No home airport selected' : $airportLabel }}</span>
                        @if ($form->home_airport_id !== null)
                            <x-ts-button color="secondary" flat xs type="button" wire:click="clearAirport">Clear</x-ts-button>
                        @endif
                    </div>

                    <div class="mt-1.5"><x-ts-input type="search" id="profile_home_airport" icon="magnifying-glass" autocomplete="off" placeholder="Search by ICAO or name" wire:model.live.debounce.250ms="airportSearch" invalidate /></div>

                    @if (mb_strlen(trim($airportSearch)) >= 2)
                        <ul class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 text-[13px] text-dark-900 shadow-lg dark:border-dark-700 dark:bg-dark-800 dark:text-dark-50" data-role="airport-results">
                            @forelse ($this->airportResults as $airport)
                                <li wire:key="airport-{{ $airport['value'] }}">
                                    <x-ts-button color="secondary" flat sm block type="button" wire:click="chooseAirport('{{ $airport['value'] }}')"><span class="w-full text-left">{{ $airport['label'] }}</span></x-ts-button>
                                </li>
                            @empty
                                <li class="px-3 py-1.5 text-dark-500 dark:text-dark-400">No airports found</li>
                            @endforelse
                        </ul>
                    @endif
                </div>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Country" for="profile_country" error="form.country" hint="Where you are based.">
                <x-ts-select.native id="profile_country" wire:model="form.country" invalidate>
                    @foreach ($this->edit->countries as $country)
                        <option value="{{ $country->value }}" wire:key="country-{{ $country->value }}">{{ $country->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Timezone" for="profile_timezone" error="form.timezone" hint="Your local timezone.">
                <x-ts-select.native id="profile_timezone" wire:model="form.timezone" invalidate>
                    @foreach ($this->edit->timezones as $timezone)
                        <option value="{{ $timezone->value }}" wire:key="timezone-{{ $timezone->value }}">{{ $timezone->label }}</option>
                    @endforeach
                </x-ts-select.native>
            </x-vms::form.field>
        </x-vms::form.section>

        <x-vms::form.section id="settings-integrations" save="integrations" title="Integrations and notifications" description="Your SimBrief account and email from the airline.">
            <x-vms::form.field inline class="px-5" label="SimBrief username" for="profile_simbrief" error="form.simbrief_username" hint="Your SimBrief account, for flight plans.">
                <x-ts-input id="profile_simbrief" wire:model="form.simbrief_username" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Opt in to emails" for="profile_opt_in" error="form.opt_in" hint="Receive news and announcements from the airline.">
                <div class="justify-self-end"><x-ts-toggle id="profile_opt_in" wire:model="form.opt_in" invalidate /></div>
            </x-vms::form.field>
        </x-vms::form.section>

        @if (count($this->edit->fields))
            <x-vms::form.section id="settings-fields" save="fields" title="Additional details" description="Details your airline asks for.">
                @foreach ($this->edit->fields as $field)
                    <x-vms::form.field inline class="px-5" :label="$field->name" :for="'profile_field_'.$field->slug" :error="'form.fields.field_'.$field->slug" :required="$field->required" wire:key="field-{{ $field->slug }}">
                        <x-ts-input :id="'profile_field_'.$field->slug" wire:model="form.fields.field_{{ $field->slug }}" invalidate />
                    </x-vms::form.field>
                @endforeach
            </x-vms::form.section>
        @endif

        @endif

        @if ($part === 'password')
        <x-vms::form.section id="settings-password" save="password" title="Change password" description="Leave the fields blank to keep your current password.">
            @if (filled(auth()->user()?->getAuthPassword()))
                <x-vms::form.field inline class="px-5" label="Current password" for="profile_current_password" error="form.current_password" hint="Needed to set a new password.">
                    <x-ts-password id="profile_current_password" autocomplete="current-password" wire:model="form.current_password" invalidate />
                </x-vms::form.field>
            @endif

            <x-vms::form.field inline class="px-5" label="New password" for="profile_password" error="form.password" hint="Leave blank to keep your current password.">
                <x-ts-password id="profile_password" autocomplete="new-password" wire:model="form.password" invalidate />
            </x-vms::form.field>

            <x-vms::form.field inline class="px-5" label="Confirm password" for="profile_password_confirmation" error="form.password_confirmation" hint="Type the new password again.">
                <x-ts-password id="profile_password_confirmation" autocomplete="new-password" wire:model="form.password_confirmation" invalidate />
            </x-vms::form.field>
        </x-vms::form.section>
        @endif
    </form>
</div>
