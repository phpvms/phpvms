@inject('shell', 'App\Features\Shell\ShellData')

{{--
  The pilot dashboard. Data: the DashboardData fields from DashboardController and the
  nav-display route; the pilot identity comes from the shell.
--}}
@php
    $pilot = $shell->user();
    $number = fn (int|float|null $value): string => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    $pilotName = $pilot['name'] ?? $name ?? __('ui.role_pilot');

    $stateColor = \Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($state['color'] ?? null);
    $stateLabel = $state['label'] ?? ($onLeave ? __('ui.on_leave') : __('airside.dashboard.status_unavailable'));

    $promotion = match (true) {
        $rank === null => __('airside.dashboard.rank_target_unavailable'),
        $rank['to'] === null => __('airside.dashboard.highest_rank'),
        $rank['hoursRemaining'] === null => __('airside.dashboard.rank_target_unavailable'),
        default => __('airside.dashboard.hours_to_promotion', ['hours' => $number($rank['hoursRemaining'])]),
    };

    // The pilot's own timezone when they set one, else the app's.
    $timezone = \Illuminate\Support\Facades\Auth::user()?->timezone;
    $hour = (int) now(in_array($timezone, \DateTimeZone::listIdentifiers(), true) ? $timezone : config('app.timezone'))->format('G');
    $greeting = match (true) {
        $hour < 12 => __('airside.dashboard.good_morning'),
        $hour < 18 => __('airside.dashboard.good_afternoon'),
        default => __('airside.dashboard.good_evening'),
    };

    // "312h 24m" becomes a large number with a small muted unit; text before the first number ("$") stays large.
    $metricParts = fn (string $value): array => collect(preg_split('/([−-]?[\d,.]+)/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY))
        ->map(fn (string $part, int $index): array => ['text' => trim($part), 'unit' => $index > 0 && ! preg_match('/^[−-]?[\d,.]+$/u', $part)])
        ->filter(fn (array $part): bool => $part['text'] !== '')
        ->all();

    $metrics = [
        trans_choice('common.flight', 2)     => $number($flights),
        trans_choice('common.hour', 2)       => $flightTimeMinutes ?? '—',
        __('airside.dashboard.transfer')    => $transferTimeMinutes ?? '—',
        __('airside.dashboard.balance')     => $balance['formatted'] ?? '—',
        __('airside.dashboard.pilot_score') => $number($pilotScore),
    ];
@endphp

<x-vms::layouts.app :title="__('common.dashboard')">
    <div class="grid gap-3.5">
        <x-render-hook :hook="new \App\Hooks\Slots\SlotPage(\App\Hooks\Slots\SlotPage::TOP, 'dashboard')" />

        <section class="vms-pilot-summary relative grid items-end gap-8 overflow-hidden rounded-(--vms-radius-xl) p-6 sm:p-10 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-10" aria-label="{{ __('airside.dashboard.pilot_summary') }}">
            {{-- Full 16:10 art pinned to the bottom, so the short hero shows the ring centre instead of a slice through the middle. --}}
            <x-vms::landing-hero-art class="absolute inset-x-0 bottom-0 aspect-[1600/1000] h-auto min-h-full w-full" />

            <div class="relative min-w-0">
                <div class="vms-pilot-eyebrow flex flex-wrap items-center gap-2.5 text-xs font-bold tracking-[0.14em] uppercase">
                    {{ __('common.dashboard') }}
                    <x-ts-badge :color="$stateColor" light round class="vms-pilot-badge gap-1.5 tracking-normal normal-case"><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $stateLabel }}</x-ts-badge>
                </div>
                <h1 class="vms-pilot-greeting mt-3.5 text-[clamp(36px,4.6vw,60px)] leading-none font-extrabold tracking-[-0.045em]">{{ $greeting }}<br><span>{{ $pilotName }}.</span></h1>
                <p class="vms-pilot-chips mt-5 flex flex-wrap gap-2 text-[13px]">
                    @if (filled($pilot['ident'] ?? null))
                        <x-ts-badge color="black" light round class="font-mono">{{ $pilot['ident'] }}</x-ts-badge>
                    @endif
                    @if (filled($pilot['callsign'] ?? null))
                        <x-ts-badge color="black" light round class="font-mono">{{ $pilot['callsign'] }}</x-ts-badge>
                    @endif
                    @if (filled($currentAirport ?? null))
                        <x-ts-badge color="black" light round class="gap-1">{!! __('airside.dashboard.at_airport', ['airport' => '<b class="font-mono font-semibold">'.e($currentAirport).'</b>']) !!}</x-ts-badge>
                    @endif
                </p>
                <x-vms::page.actions hook="dashboard" class="mt-4" />
            </div>

            <div class="vms-rank relative grid min-w-0 gap-2.5 rounded-(--vms-radius-lg) bg-white/95 p-6 backdrop-blur-md dark:bg-dark-800/95" aria-label="{{ __('airside.dashboard.rank_progress') }}">
                <div class="flex flex-wrap justify-between gap-x-2.5 gap-y-0.5 text-xs text-dark-600 dark:text-dark-400">
                    <span class="vms-rank-label font-bold whitespace-nowrap tracking-[0.12em] uppercase">{{ __('airside.dashboard.rank_progress') }}</span>
                    <span>{{ $rank['from'] ?? '—' }}@if (($rank['to'] ?? null) !== null) <span aria-hidden="true">→</span> {{ $rank['to'] }}@endif</span>
                </div>
                <strong class="font-mono text-[26px] font-extrabold tracking-tight">{{ $number($rank['currentHours'] ?? null) }} <small class="text-sm font-medium tracking-normal text-dark-600 dark:text-dark-400">@if (($rank['targetHours'] ?? null) !== null)/ {{ $number($rank['targetHours']) }} @endif {{ __('airside.dashboard.hours_short') }}</small></strong>
                @if (($rank['targetHours'] ?? null) !== null)
                    {{-- The native element: TallStackUI's bar renders role="progressbar" with no accessible name. --}}
                    <progress class="h-2 w-full appearance-none overflow-hidden rounded-full bg-dark-200 accent-primary-600 dark:bg-dark-700 [&::-moz-progress-bar]:bg-primary-600 [&::-webkit-progress-bar]:bg-dark-200 dark:[&::-webkit-progress-bar]:bg-dark-700 [&::-webkit-progress-value]:rounded-full [&::-webkit-progress-value]:bg-primary-600" value="{{ $rank['pct'] }}" max="100" aria-label="{{ __('airside.dashboard.rank_progress_of', ['rank' => $rank['from'], 'percent' => $rank['pct']]) }}">{{ $rank['pct'] }}%</progress>
                @endif
                <p class="vms-rank-label flex justify-between gap-2.5 text-[13px]">
                    @if (($rank['targetHours'] ?? null) !== null)
                        <span>{{ $rank['pct'] }}%</span>
                    @endif
                    <span class="ml-auto">{{ $promotion }}</span>
                </p>
            </div>
        </section>

        <dl class="vms-metrics grid grid-cols-2 gap-3.5 sm:grid-cols-3 min-[75rem]:grid-cols-5" aria-label="{{ __('airside.dashboard.pilot_statistics') }}">
            @foreach ($metrics as $label => $value)
                <div class="vms-metric min-w-0 rounded-(--vms-radius-lg) px-5 pt-4.5 pb-5">
                    <dt class="text-xs font-semibold text-dark-400">{{ $label }}</dt>
                    <dd @class(['m-0 mt-2 text-2xl font-bold tracking-tight tabular-nums', 'whitespace-nowrap' => $label === __('airside.dashboard.balance'), 'wrap-anywhere' => $label !== __('airside.dashboard.balance')])>
                        @foreach ($metricParts($value) as $part)@if ($part['unit'])<small class="mr-1.5 ml-0.5 text-[13px] font-medium tracking-normal text-dark-400">{{ $part['text'] }}</small>@else{{ $part['text'] }}@endif@endforeach
                    </dd>
                </div>
            @endforeach
        </dl>

        <livewire:dashboard::dashboard-board :route="$route" />

        <x-render-hook :hook="new \App\Hooks\Slots\SlotPage(\App\Hooks\Slots\SlotPage::BOTTOM, 'dashboard')" />

        {{-- The bid drawer: the Next flight widget opens it with assignment-drawer.open. --}}
        <livewire:bids::assignment-drawer />
    </div>

    <x-slot:scripts>
        @airsideVite(['resources/js/islands/route-map.ts'])
    </x-slot:scripts>
</x-vms::layouts.app>
