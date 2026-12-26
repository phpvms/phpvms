{{-- Decoded METAR widget. Data comes from App\Widgets\Weather: config, metar, taf, unit_alt, unit_dist, unit_temp. --}}
@if ($metar)
    <section class="vms-widget grid gap-2 rounded-md p-4" aria-label="@lang('dashboard.weatherat', ['ICAO' => $config['icao']])">
        <p>@lang('dashboard.weatherat', ['ICAO' => $config['icao']])</p>
        <p class="break-words font-mono text-[11px] leading-relaxed">{{ $metar['raw'] }}</p>

        {{-- Flattened so the decoded block reads like the old inline disclosure inside the widget. --}}
        <x-ts-accordion shadowless class="rounded-none! bg-transparent! text-[13px] dark:bg-transparent! [&>div>button]:px-0! [&>div>button]:py-1! [&>div>button]:text-[13px]! [&>div>div>div]:px-0! [&>div>div>div]:pb-0!">
            <x-ts-accordion.items :title="__('widgets.weather.showdecoded')">
                <dl class="mt-2 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1">
                    @if ($config['raw_only'] != true)
                        <dt>@lang('widgets.weather.conditions')</dt>
                        <dd>{{ $metar['category'] }}</dd>

                        <dt>@lang('widgets.weather.wind')</dt>
                        <dd>
                            @if ($metar['wind_speed'] < '1')
                                {{ __('widgets.weather.calm') }}
                            @else
                                {{ $metar['wind_speed'] }} kts @lang('common.from') {{ $metar['wind_direction_label'] }} ({{ $metar['wind_direction'] }}&deg;)
                            @endif
                            @if ($metar['wind_gust_speed'])
                                @lang('widgets.weather.guststo') {{ $metar['wind_gust_speed'] }}
                            @endif
                        </dd>

                        @if ($metar['visibility'])
                            <dt>{{ __('widgets.weather.visibility_label') }}</dt>
                            <dd>{{ $metar['visibility'][$unit_dist] }} {{ $unit_dist }}</dd>
                        @endif

                        @if ($metar['present_weather_report'] && $metar['present_weather_report'] != 'Dry')
                            <dt>{{ __('widgets.weather.phenomena') }}</dt>
                            <dd>{{ $metar['present_weather_report'] }}</dd>
                        @endif

                        @if ($metar['clouds'] || $metar['cavok'])
                            <dt>@lang('widgets.weather.clouds')</dt>
                            <dd>
                                {{ $unit_alt === 'ft' ? $metar['clouds_report_ft'] : $metar['clouds_report'] }}
                                @if ($metar['cavok'] == 1)
                                    {{ __('widgets.weather.cavok') }}
                                @endif
                            </dd>
                        @endif

                        @if ($metar['temperature'])
                            <dt>@lang('widgets.weather.temp')</dt>
                            <dd>
                                {{ $metar['temperature'][$unit_temp] ?: 0 }} &deg;{{ strtoupper($unit_temp) }}
                                @if ($metar['dew_point'])
                                    , @lang('widgets.weather.dewpoint') {{ $metar['dew_point'][$unit_temp] ?: 0 }} &deg;{{ strtoupper($unit_temp) }}
                                @endif
                                @if ($metar['humidity'])
                                    , @lang('widgets.weather.humidity') {{ $metar['humidity'] }}%
                                @endif
                            </dd>
                        @endif

                        @if ($metar['barometer'])
                            <dt>@lang('widgets.weather.barometer')</dt>
                            <dd>{{ number_format($metar['barometer']['hPa']) }} hPa / {{ number_format($metar['barometer']['inHg'], 2) }} inHg</dd>
                        @endif

                        @if ($metar['remarks'])
                            <dt>@lang('widgets.weather.remarks')</dt>
                            <dd>{{ $metar['remarks'] }}</dd>
                        @endif

                        <dt>@lang('widgets.weather.updated')</dt>
                        <dd>{{ $metar['observed_time'] }} ({{ $metar['observed_age'] }})</dd>
                    @endif

                    <dt>TAF</dt>
                    <dd class="break-words font-mono text-[11px]">{{ $taf ? $taf['raw'] : __('widgets.weather.nometar') }}</dd>
                </dl>
            </x-ts-accordion.items>
        </x-ts-accordion>
    </section>
@else
    <p class="vms-widget rounded-md p-4 text-center text-[13px]">@lang('widgets.weather.nometar')</p>
@endif
