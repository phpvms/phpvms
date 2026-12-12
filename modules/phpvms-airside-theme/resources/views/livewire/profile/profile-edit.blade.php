<div>
    {{-- Laid out like the admin Settings page: one category per group, each setting a row with the label and hint on the left and the control on the right. --}}
    <x-ts-card aria-label="Settings">
        <x-slot:header>
        <div class="grid gap-0.5"><h2 class="text-sm font-semibold">{{ 'Settings' }}</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ 'Update your details. Leave the password fields blank to keep your current password.' }}</p></div>
    </x-slot:header>
        <form wire:submit="save" class="grid gap-8" enctype="multipart/form-data">
            <section class="grid" aria-labelledby="settings-account">
                <h3 id="settings-account" class="border-b border-dark-200 pb-2 text-base font-semibold dark:border-dark-600">Account</h3>
                <div class="divide-y divide-dark-200 dark:divide-dark-600">
                    <x-vms::form.field inline label="Name" for="profile_name" error="form.name" hint="Shown on your profile." required>
                        <x-ts-input id="profile_name" autocomplete="name" wire:model="form.name" invalidate />
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Email" for="profile_email" error="form.email" hint="Your contact address." required>
                        <x-ts-input type="email" id="profile_email" autocomplete="email" wire:model="form.email" invalidate />
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Avatar" for="profile_avatar" error="form.avatar" :hint="'JPEG or PNG. Resized to '.$this->edit->avatarWidth.'x'.$this->edit->avatarHeight.'.'">
                        <x-ts-input type="file" id="profile_avatar" accept="image/jpeg,image/png" wire:model="form.avatar" invalidate />
                        <p class="text-xs" wire:loading wire:target="form.avatar">Uploading…</p>
                    </x-vms::form.field>
                </div>
            </section>

            <section class="grid" aria-labelledby="settings-airline">
                <h3 id="settings-airline" class="border-b border-dark-200 pb-2 text-base font-semibold dark:border-dark-600">Airline and location</h3>
                <div class="divide-y divide-dark-200 dark:divide-dark-600">
                    <x-vms::form.field inline label="Airline" for="profile_airline" error="form.airline_id" hint="The airline you fly for." required>
                        <x-ts-select.native id="profile_airline" wire:model="form.airline_id" invalidate>
                            @foreach ($this->edit->airlines as $airline)
                                <option value="{{ $airline->value }}" wire:key="airline-{{ $airline->value }}">{{ $airline->label }}</option>
                            @endforeach
                        </x-ts-select.native>
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Home airport" for="profile_home_airport" error="form.home_airport_id" :hint="$this->edit->hubsOnly ? 'Your base. Hubs only.' : 'Your base.'">
                        <div class="relative">
                            <div class="flex items-center justify-between gap-2 rounded-md px-3 py-1.5 text-[13px]" data-role="home-airport-selected">
                                <span>{{ $airportLabel === '' ? 'No home airport selected' : $airportLabel }}</span>
                                @if ($form->home_airport_id !== null)
                                    <x-ts-button scope="airside.bare" color="none" flat type="button" class="text-xs" wire:click="clearAirport">Clear</x-ts-button>
                                @endif
                            </div>

                            <div class="mt-1.5"><x-ts-input type="search" id="profile_home_airport" icon="magnifying-glass" autocomplete="off" placeholder="Search by ICAO or name" wire:model.live.debounce.250ms="airportSearch" invalidate /></div>

                            @if (mb_strlen(trim($airportSearch)) >= 2)
                                <ul class="absolute z-30 mt-1 max-h-56 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 text-[13px] text-dark-900 shadow-lg dark:border-dark-700 dark:bg-dark-800 dark:text-dark-50" data-role="airport-results">
                                    @forelse ($this->airportResults as $airport)
                                        <li wire:key="airport-{{ $airport['value'] }}">
                                            <x-ts-button scope="airside.bare" color="none" flat type="button" class="block w-full cursor-pointer px-3 py-1.5 text-left hover:bg-gray-100 focus-visible:bg-gray-100 focus-visible:outline-none dark:hover:bg-dark-700 dark:focus-visible:bg-dark-700" wire:click="chooseAirport('{{ $airport['value'] }}')">{{ $airport['label'] }}</x-ts-button>
                                        </li>
                                    @empty
                                        <li class="px-3 py-1.5 text-dark-500 dark:text-dark-400">No airports found</li>
                                    @endforelse
                                </ul>
                            @endif
                        </div>
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Country" for="profile_country" error="form.country" hint="Where you are based.">
                        <x-ts-select.native id="profile_country" wire:model="form.country" invalidate>
                            @foreach ($this->edit->countries as $country)
                                <option value="{{ $country->value }}" wire:key="country-{{ $country->value }}">{{ $country->label }}</option>
                            @endforeach
                        </x-ts-select.native>
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Timezone" for="profile_timezone" error="form.timezone" hint="Your local timezone.">
                        <x-ts-select.native id="profile_timezone" wire:model="form.timezone" invalidate>
                            @foreach ($this->edit->timezones as $timezone)
                                <option value="{{ $timezone->value }}" wire:key="timezone-{{ $timezone->value }}">{{ $timezone->label }}</option>
                            @endforeach
                        </x-ts-select.native>
                    </x-vms::form.field>
                </div>
            </section>

            <section class="grid" aria-labelledby="settings-integrations">
                <h3 id="settings-integrations" class="border-b border-dark-200 pb-2 text-base font-semibold dark:border-dark-600">Integrations and notifications</h3>
                <div class="divide-y divide-dark-200 dark:divide-dark-600">
                    <x-vms::form.field inline label="SimBrief username" for="profile_simbrief" error="form.simbrief_username" hint="Your SimBrief account, for flight plans.">
                        <x-ts-input id="profile_simbrief" wire:model="form.simbrief_username" invalidate />
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Opt in to emails" for="profile_opt_in" error="form.opt_in" hint="Receive news and announcements from the airline.">
                        <div class="justify-self-end"><x-ts-toggle id="profile_opt_in" wire:model="form.opt_in" invalidate /></div>
                    </x-vms::form.field>
                </div>
            </section>

            @if (count($this->edit->fields))
                <section class="grid" aria-labelledby="settings-fields">
                    <h3 id="settings-fields" class="border-b border-dark-200 pb-2 text-base font-semibold dark:border-dark-600">Additional details</h3>
                    <div class="divide-y divide-dark-200 dark:divide-dark-600">
                        @foreach ($this->edit->fields as $field)
                            <x-vms::form.field inline :label="$field->name" :for="'profile_field_'.$field->slug" :error="'form.fields.field_'.$field->slug" :required="$field->required" wire:key="field-{{ $field->slug }}">
                                <x-ts-input :id="'profile_field_'.$field->slug" wire:model="form.fields.field_{{ $field->slug }}" invalidate />
                            </x-vms::form.field>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="grid" aria-labelledby="settings-password">
                <h3 id="settings-password" class="border-b border-dark-200 pb-2 text-base font-semibold dark:border-dark-600">Change password</h3>
                <div class="divide-y divide-dark-200 dark:divide-dark-600">
                    <x-vms::form.field inline label="New password" for="profile_password" error="form.password" hint="Leave blank to keep your current password.">
                        <x-ts-password id="profile_password" autocomplete="new-password" wire:model="form.password" invalidate />
                    </x-vms::form.field>

                    <x-vms::form.field inline label="Confirm password" for="profile_password_confirmation" error="form.password_confirmation" hint="Type the new password again.">
                        <x-ts-password id="profile_password_confirmation" autocomplete="new-password" wire:model="form.password_confirmation" invalidate />
                    </x-vms::form.field>
                </div>
            </section>

            <div class="flex justify-end border-t border-dark-200 pt-4 dark:border-dark-600">
                <x-ts-button submit wire:loading.attr="disabled" wire:target="save">Save changes</x-ts-button>
            </div>
        </form>
    </x-ts-card>
</div>
