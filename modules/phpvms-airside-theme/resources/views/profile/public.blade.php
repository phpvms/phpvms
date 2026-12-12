{{-- The public pilot profile: stats, the routes map, ratings, awards, tours, details, addon cards. Anyone sees this; index.blade.php puts it in the owner's Profile tab. Variable: $profile (ProfileData). --}}
@inject('shell', 'App\Features\Shell\ShellData')
<div class="grid gap-4">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-ts-stats title="Total Hours"><span class="font-semibold tabular-nums text-cyan-600 dark:text-cyan-400 font-mono text-2xl">{{ $profile->flightTimeMinutes ?? '—' }}</span></x-ts-stats>
        <x-ts-stats title="Flights"><span class="font-semibold tabular-nums text-green-600 dark:text-green-400 text-2xl">{{ $profile->flights ?? '—' }}</span></x-ts-stats>
        <x-ts-stats title="Home"><span class="font-semibold tabular-nums text-primary-600 dark:text-primary-400 font-mono text-xl">{{ $profile->homeAirport?->icao ?? '—' }}</span></x-ts-stats>
        <x-ts-stats title="Current"><span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400 font-mono text-xl">{{ $profile->currentAirport?->icao ?? '—' }}</span></x-ts-stats>
    </div>

    {{-- Left: the pilot's activity and details. Right: the routes map, awards and tours. --}}
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)]">
        <div class="grid min-w-0 gap-4">
            @php($activity = app(\App\Http\Controllers\Frontend\FeedController::class)->forUser(\App\Models\User::query()->findOrFail($profile->id)))
            @php($markers = ['pirep' => ['primary', 'phosphor.airplane-tilt.light'], 'pilot_joined' => ['green', 'phosphor.user-plus.light'], 'award' => ['amber', 'phosphor.trophy.light'], 'tour' => ['cyan', 'phosphor.map-trifold.light']])
            <x-ts-card header="Activity" aria-label="Activity">
                @if ($activity === [])
                    <p class="m-0 text-[13px] text-dark-500 dark:text-dark-400">No activity yet.</p>
                @else
                    <x-ts-timeline compact style="light">
                        @foreach ($activity as $event)
                            @php([$color, $icon] = $markers[$event->type] ?? ['gray', 'phosphor.lightning.light'])
                            <x-ts-timeline.items :title="$event->title" :description="$event->subtitle" :date="\App\Features\Dashboard\Livewire\ActivityFeed::timeAgo($event->timestamp)" :icon="$icon" :color="$color" />
                        @endforeach
                    </x-ts-timeline>
                @endif
            </x-ts-card>

            @if (count($profile->typeRatings))
                <x-ts-card header="Type ratings" aria-label="Type ratings">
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

            @if (count($profile->fields))
                <x-ts-card header="Details" aria-label="Fields">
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

            {{-- Addon extension point: cards for the profile body. The context carries the profile (with isOwnProfile). --}}
            <x-render-hook :hook="new \App\Hooks\Slots\SlotProfileCards($profile)" />
        </div>

        <div class="grid min-w-0 gap-4">
            {{-- The last 50 distinct routes (islands/pilot-routes.ts, GET /api/pilots/{id}/routes); the button expands it and lets it pan and zoom. --}}
            <div class="vms-pilot-routes min-w-0" data-airside-island="pilot-routes" data-url="{{ route('api.pilots.routes', ['id' => $profile->id]) }}" role="region" aria-label="Routes flown" wire:ignore>
                <script type="application/json">{!! json_encode($shell->map()->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
                <div class="vms-pilot-routes__map" data-role="map"></div>
                <x-ts-button color="secondary" light sm type="button" class="vms-pilot-routes__zoom" data-role="zoom" aria-expanded="false" aria-label="Expand the routes map">
                    <span data-icon="expand"><x-vms::ui.icon name="corners-out" class="size-4" /></span>
                    <span data-icon="collapse"><x-vms::ui.icon name="corners-in" class="size-4" /></span>
                </x-ts-button>
            </div>
            @airsideVite('resources/js/islands/pilot-routes.ts')

            <x-ts-card aria-label="Awards">
                <x-slot:header>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold">Awards &amp; merits</h2>
                        <x-ts-badge color="slate" light :text="count($profile->awards).' earned'" />
                    </div>
                </x-slot:header>

                @if (count($profile->awards) === 0)
                    <p class="text-[13px]">No awards earned yet.</p>
                @else
                    <div class="grid gap-3">
                        @foreach ($profile->awards as $award)
                            <div class="flex items-start gap-3 rounded-md p-3" aria-label="{{ $award->name }}, earned">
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
                                    <p class="text-xs">{{ $award->description ?? 'Qualifier unavailable' }}</p>
                                    <span>Earned</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ts-card>

            <x-ts-card aria-label="Tours completed">
                <x-slot:header>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold">Tours completed</h2>
                        <x-ts-badge color="slate" light :text="count($profile->tours).' completed'" />
                    </div>
                </x-slot:header>

                @if (count($profile->tours) === 0)
                    <p class="text-[13px]">No tours completed yet.</p>
                @else
                    <div class="grid gap-3">
                        @foreach ($profile->tours as $tour)
                            <div class="flex items-start gap-3 rounded-md p-3" aria-label="{{ $tour->name }}, completed">
                                <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full">
                                    @if ($tour->image)
                                        <img src="{{ $tour->image }}" alt="" class="size-full object-cover" />
                                    @else
                                        <x-vms::ui.icon name="map" class="size-5" />
                                    @endif
                                </span>
                                <div class="grid min-w-0 gap-0.5">
                                    <h3 class="text-[13px] font-semibold">{{ $tour->name }}</h3>
                                    <p class="text-xs">{{ $tour->legs }} {{ $tour->legs === 1 ? 'leg' : 'legs' }}</p>
                                    @if ($tour->completedAt)
                                        <span>Completed {{ \Illuminate\Support\Carbon::parse($tour->completedAt)->utc()->format('M j, Y') }}</span>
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
