{{-- The public pilot profile: stats, the routes map, ratings, awards, tours, details, addon cards. Anyone sees this; index.blade.php puts it in the owner's Profile tab. Variable: $profile (ProfileData). --}}
@inject('shell', 'App\Features\Shell\ShellData')
<div class="grid gap-4">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" data-profile-live="stats">
        <x-ts-stats :title="__('dashboard.total_hours')"><span class="font-semibold tabular-nums text-cyan-600 dark:text-cyan-400 font-mono text-2xl">{{ $profile->flightTimeMinutes ?? '—' }}</span></x-ts-stats>
        <x-ts-stats :title="trans_choice('common.flight', 2)"><span class="font-semibold tabular-nums text-green-600 dark:text-green-400 text-2xl">{{ $profile->flights ?? '—' }}</span></x-ts-stats>
        <x-ts-stats :title="__('airside.profile.home')"><span class="font-semibold tabular-nums text-primary-600 dark:text-primary-400 font-mono text-xl">{{ $profile->homeAirport?->icao ?? '—' }}</span></x-ts-stats>
        <x-ts-stats :title="__('airside.profile.current')"><span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400 font-mono text-xl">{{ $profile->currentAirport?->icao ?? '—' }}</span></x-ts-stats>
    </div>

    {{-- Left: the pilot's activity and details. Right: the routes map, awards and tours. --}}
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)]">
        <div class="grid min-w-0 gap-4">
            @php
                $activity = app(\App\Features\ActivityFeed\Queries\Feed::class)->forUser(\App\Models\User::query()->findOrFail($profile->id), auth()->user());
            @endphp
            <x-ts-card :header="__('ui.activity')" :aria-label="__('ui.activity')">
                @if ($activity === [])
                    <p class="m-0 text-xs text-dark-500 dark:text-dark-400">{{ __('airside.profile.no_activity') }}</p>
                @else
                    <x-vms::feed.timeline :events="$activity" />
                @endif
            </x-ts-card>

            @if (count($profile->typeRatings))
                <x-ts-card :header="__('airside.profile.type_ratings')" :aria-label="__('airside.profile.type_ratings')">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($profile->typeRatings as $rating)
                            <x-ts-badge color="slate" light lg>
                                <span class="mr-1 font-mono font-semibold">{{ $rating->type }}</span>
                                {{ $rating->name }}
                            </x-ts-badge>
                        @endforeach
                    </div>
                </x-ts-card>
            @endif

            <div class="contents" data-profile-live="details">
            @if (count($profile->fields))
                <x-ts-card :header="__('airside.flights.details')" :aria-label="trans_choice('common.field', 2)">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ($profile->fields as $field)
                            <div class="grid gap-0.5">
                                <dt>{{ $field->name }}</dt>
                                <dd class="text-[13px]">{{ $field->value ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ts-card>
            @endif
            </div>

            {{-- Addon extension point: cards for the profile body. The context carries the profile (with isOwnProfile). --}}
            <x-render-hook :hook="new \App\Hooks\Slots\SlotProfileCards($profile)" />
        </div>

        <div class="grid min-w-0 gap-4">
            {{-- The last 50 distinct routes (islands/pilot-routes.ts, GET /api/pilots/{id}/routes); the button expands it and lets it pan and zoom. --}}
            <div class="vms-pilot-routes min-w-0" data-airside-island="pilot-routes" data-url="{{ route('api.pilots.routes', ['id' => $profile->id]) }}" role="region" aria-label="{{ __('airside.profile.routes_flown') }}" wire:ignore>
                <script type="application/json">{!! json_encode($shell->map()->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
                <div class="vms-pilot-routes__map" data-role="map"></div>
                <x-ts-button color="secondary" light sm type="button" class="vms-pilot-routes__zoom" data-role="zoom" aria-expanded="false" :aria-label="__('airside.profile.expand_routes_map')">
                    <span data-icon="expand"><x-vms::ui.icon name="corners-out" class="size-4" /></span>
                    <span data-icon="collapse"><x-vms::ui.icon name="corners-in" class="size-4" /></span>
                </x-ts-button>
            </div>
            @airsideVite('resources/js/islands/pilot-routes.ts')

            <x-ts-card :aria-label="__('airside.profile.awards')">
                <x-slot:header>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold">{{ __('airside.profile.awards_and_merits') }}</h2>
                        <x-ts-badge color="slate" light :text="trans_choice('airside.profile.earned_count', count($profile->awards))" />
                    </div>
                </x-slot:header>

                @if (count($profile->awards) === 0)
                    <p class="text-[13px]">{{ __('airside.profile.no_awards') }}</p>
                @else
                    @php
                        // Reactions hang on the earned row, not on the award
                        $earned = \App\Models\UserAward::query()->where('user_id', $profile->id)->pluck('id', 'award_id');
                        app(\App\Features\Reactions\Queries\ReactionSummaries::class)->preload('user_award', $earned->values()->all(), auth()->user());
                    @endphp
                    <div class="grid gap-3">
                        @foreach ($profile->awards as $award)
                            <div id="award-{{ $earned[$award->id] ?? '' }}" class="flex scroll-mt-24 items-start gap-3 rounded-md p-3" aria-label="{{ __('airside.profile.award_earned', ['award' => $award->name]) }}">
                                <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-md">
                                    @if ($award->image)
                                        <img src="{{ $award->image }}" alt="" class="size-full object-contain" />
                                    @else
                                        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                            <circle cx="12" cy="9" r="6" />
                                            <path d="M8.5 14 7 22l5-3 5 3-1.5-8" />
                                        </svg>
                                    @endif
                                </span>
                                <div class="grid min-w-0 gap-0.5">
                                    <h3 class="text-[13px] font-semibold">{{ $award->name }}</h3>
                                    <p class="text-xs">{{ $award->description ?? __('airside.profile.qualifier_unavailable') }}</p>
                                    <span>{{ __('airside.profile.earned') }}</span>
                                    @if (isset($earned[$award->id]))
                                        <div class="pt-1.5">
                                            <livewire:reactions::reaction-bar type="user_award" :target="$earned[$award->id]" :key="'reactions-award-'.$earned[$award->id]" />
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ts-card>

            <x-ts-card :aria-label="__('airside.profile.tours_completed')">
                <x-slot:header>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold">{{ __('airside.profile.tours_completed') }}</h2>
                        <x-ts-badge color="slate" light :text="trans_choice('airside.profile.completed_count', count($profile->tours))" />
                    </div>
                </x-slot:header>

                @if (count($profile->tours) === 0)
                    <p class="text-[13px]">{{ __('airside.profile.no_tours') }}</p>
                @else
                    <div class="grid gap-3">
                        @foreach ($profile->tours as $tour)
                            <div class="flex items-start gap-3 rounded-md p-3" aria-label="{{ __('airside.profile.tour_completed', ['tour' => $tour->name]) }}">
                                <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full">
                                    @if ($tour->image)
                                        <img src="{{ $tour->image }}" alt="" class="size-full object-cover" />
                                    @else
                                        <x-vms::ui.icon name="map" class="size-5" />
                                    @endif
                                </span>
                                <div class="grid min-w-0 gap-0.5">
                                    <h3 class="text-[13px] font-semibold">{{ $tour->name }}</h3>
                                    <p class="text-xs">{{ trans_choice('airside.tours.leg_count', $tour->legs) }}</p>
                                    @if ($tour->completedAt)
                                        <span>{{ __('airside.profile.completed_on', ['date' => \Illuminate\Support\Carbon::parse($tour->completedAt)->utc()->format('M j, Y')]) }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ts-card>
        </div>
    </div>
</div>
