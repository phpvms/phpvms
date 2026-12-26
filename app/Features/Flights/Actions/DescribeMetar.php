<?php

declare(strict_types=1);

namespace App\Features\Flights\Actions;

use App\Http\Data\MetarDescriptionData;
use App\Support\Metar;

/**
 * Turn a parsed METAR into one plain sentence and a Meteocons icon, the way
 * an ACARS weather message would read it.
 */
final readonly class DescribeMetar
{
    /** Lowercase codes of the translations under `airports.metar`. */
    private const array COMPASS = ['n', 'ne', 'e', 'se', 's', 'sw', 'w', 'nw'];

    private const array SKY = ['FEW', 'SCT', 'BKN', 'OVC', 'VV'];

    private const array CHARACTERISTICS = ['MI', 'PR', 'BC', 'DR', 'BL', 'FZ'];

    private const array TYPES = [
        'DZ', 'RA', 'SN', 'SG', 'IC', 'PE', 'GR', 'GS', 'UP',
        'BR', 'FG', 'FU', 'VA', 'DU', 'SA', 'HZ', 'SQ', 'FC',
    ];

    public function handle(Metar $metar, ?float $lat = null, ?float $lon = null): MetarDescriptionData
    {
        $category = is_string($metar->result['category']) ? $metar->result['category'] : null;
        $layers = $this->layers($metar);
        $groups = is_array($metar->result['present_weather']) ? $metar->result['present_weather'] : [];
        $temperature = $metar->temperature;
        $wind = $this->wind($metar);

        if ($metar->result['station'] === null && $layers === [] && $wind === null && $temperature === null && $metar->result['cavok'] !== true) {
            return new MetarDescriptionData('not-available-fill', __('airports.metar.unavailable'), $category);
        }

        $isDay = $this->isDay($metar, $lat, $lon);
        $parts = [];

        $weather = $this->presentWeather($groups);
        if ($weather !== null) {
            $parts[] = $weather.'.';
        }

        $sky = $this->sky($metar, $layers);
        if (isset($temperature['celsius'])) {
            $sky .= ', '.round((float) $temperature['celsius']).'°C';
        }

        $parts[] = $sky.'.';

        if ($wind !== null) {
            $parts[] = $wind.'.';
        }

        return new MetarDescriptionData(
            icon: $this->icon($groups, $metar->result['cavok'] === true ? null : $this->skyLayer($layers), $isDay),
            sentence: implode(' ', $parts),
            category: $category,
        );
    }

    /**
     * Cloud layers, lowest first. Metar drops the cover of a layer whose height
     * is not reported (`BKN///`), so those are read back from the raw report and
     * sort after the layers with a known height.
     *
     * @return list<array{amount: string, ft: int|null}>
     */
    private function layers(Metar $metar): array
    {
        $layers = [];

        foreach (is_array($metar->clouds) ? $metar->clouds : [] as $cloud) {
            $amount = $cloud['amount'] ?? null;
            if (!in_array($amount, self::SKY, true) || $cloud['height'] === null) {
                continue;
            }

            $layers[] = ['amount' => $amount, 'ft' => (int) round($cloud['height']['ft'])];
        }

        $raw = is_string($metar->result['raw']) ? $metar->result['raw'] : '';
        preg_match_all('/(?<=\s)(VV|FEW|SCT|BKN|OVC)\/\/\/(?:CB|TCU|\/\/\/)?(?=\s|$)/', $raw, $unknown);
        foreach ($unknown[1] as $amount) {
            $layers[] = ['amount' => $amount, 'ft' => null];
        }

        usort($layers, static fn (array $a, array $b): int => ($a['ft'] ?? PHP_INT_MAX) <=> ($b['ft'] ?? PHP_INT_MAX));

        return $layers;
    }

    /**
     * The ceiling (lowest broken, overcast or vertical visibility), else the lowest layer.
     *
     * @param  list<array{amount: string, ft: int|null}> $layers
     * @return array{amount: string, ft: int|null}|null
     */
    private function skyLayer(array $layers): ?array
    {
        foreach ($layers as $layer) {
            if (in_array($layer['amount'], ['BKN', 'OVC', 'VV'], true)) {
                return $layer;
            }
        }

        return $layers[0] ?? null;
    }

    /**
     * @param list<array{amount: string, ft: int|null}> $layers
     */
    private function sky(Metar $metar, array $layers): string
    {
        $layer = $metar->result['cavok'] === true ? null : $this->skyLayer($layers);
        if ($layer === null) {
            return __('airports.metar.sky.clear');
        }

        $sky = __('airports.metar.sky.'.strtolower($layer['amount']));

        if ($layer['ft'] === null) {
            return $sky;
        }

        return __('airports.metar.sky_at', ['sky' => $sky, 'height' => number_format($layer['ft'])]);
    }

    private function wind(Metar $metar): ?string
    {
        $speed = $metar->wind_speed;
        if ($speed === null) {
            return null;
        }

        $knots = (int) round($speed->toUnit('knots'));
        if ($knots === 0) {
            return __('airports.metar.wind_calm');
        }

        if ($metar->result['wind_direction_varies'] === true) {
            $text = __('airports.metar.wind_variable', ['speed' => $knots]);
        } elseif ($metar->wind_direction === null) {
            $text = __('airports.metar.wind', ['speed' => $knots]);
        } else {
            $compass = self::COMPASS[(int) round($metar->wind_direction / 45) % 8];
            $text = __('airports.metar.wind_from', [
                'direction' => __('airports.metar.compass.'.$compass),
                'speed'     => $knots,
            ]);
        }

        $gust = $metar->result['wind_gust_speed'];
        if ($gust !== null) {
            $text = __('airports.metar.gusting', ['wind' => $text, 'speed' => (int) round($gust->toUnit('knots'))]);
        }

        return $text;
    }

    /**
     * @param list<array{intensity: ?string, types: ?list<string>, characteristics: ?string}> $groups
     */
    private function presentWeather(array $groups): ?string
    {
        $phrases = [];

        foreach ($groups as $group) {
            $types = array_map(
                static fn (string $code): string => in_array($code, self::TYPES, true) ? __('airports.metar.type.'.strtolower($code)) : $code,
                $group['types'] ?? [],
            );
            $characteristic = $group['characteristics'] ?? null;

            $phrase = implode(' '.__('airports.metar.and').' ', $types);
            if ($characteristic === 'TS') {
                $phrase = $phrase === ''
                    ? __('airports.metar.thunderstorm')
                    : __('airports.metar.thunderstorm_with', ['weather' => $phrase]);
            } elseif ($characteristic === 'SH') {
                $phrase = $phrase === ''
                    ? __('airports.metar.showers')
                    : __('airports.metar.showers_of', ['weather' => $phrase]);
            }

            if (in_array($characteristic, self::CHARACTERISTICS, true)) {
                $phrase = __('airports.metar.characteristic.'.strtolower($characteristic), ['weather' => $phrase]);
            }

            $phrase = trim(match ($group['intensity'] ?? '') {
                '-'     => __('airports.metar.intensity.light', ['weather' => $phrase]),
                '+'     => __('airports.metar.intensity.heavy', ['weather' => $phrase]),
                default => $phrase,
            });
            if ($phrase === '') {
                continue;
            }

            if (($group['intensity'] ?? '') === 'VC') {
                $phrase = __('airports.metar.vicinity', ['weather' => $phrase]);
            }

            $phrases[] = $phrase;
        }

        return $phrases === [] ? null : ucfirst(implode(', ', $phrases));
    }

    /**
     * @param list<array{intensity: ?string, types: ?list<string>, characteristics: ?string}> $groups
     * @param array{amount: string, ft: int|null}|null                                        $layer
     */
    private function icon(array $groups, ?array $layer, bool $isDay): string
    {
        $time = $isDay ? 'day' : 'night';
        $types = [];
        $thunderstorm = false;

        foreach ($groups as $group) {
            $types = [...$types, ...($group['types'] ?? [])];
            $thunderstorm = $thunderstorm || ($group['characteristics'] ?? null) === 'TS';
        }

        $has = static fn (string ...$codes): bool => array_intersect($codes, $types) !== [];

        return match (true) {
            $thunderstorm                                    => 'thunderstorms-'.$time.'-fill',
            $has('SN', 'SG')                                 => 'snow-fill',
            $has('PE', 'IC')                                 => 'sleet-fill',
            $has('GR', 'GS')                                 => 'hail-fill',
            $has('RA', 'UP')                                 => 'rain-fill',
            $has('DZ')                                       => 'drizzle-fill',
            $has('FG')                                       => 'fog-fill',
            $has('BR')                                       => 'mist-fill',
            $has('HZ', 'FU', 'VA', 'DU', 'SA')               => 'haze-'.$time.'-fill',
            $layer === null                                  => 'clear-'.$time.'-fill',
            in_array($layer['amount'], ['FEW', 'SCT'], true) => 'partly-cloudy-'.$time.'-fill',
            $layer['amount'] === 'BKN'                       => 'overcast-'.$time.'-fill',
            default                                          => 'overcast-fill',
        };
    }

    /**
     * Day or night at the observation time. Defaults to day without a position.
     */
    private function isDay(Metar $metar, ?float $lat, ?float $lon): bool
    {
        if ($lat === null || $lon === null) {
            return true;
        }

        $observed = is_string($metar->observed_date) ? strtotime($metar->observed_date) : false;
        $at = $observed === false ? time() : $observed;

        $today = date_sun_info($at, $lat, $lon);
        if ($today['sunrise'] === true) {
            return true;
        }

        if ($today['sunrise'] === false) {
            return false;
        }

        $events = [];
        foreach ([-86400, 0, 86400] as $offset) {
            $info = date_sun_info($at + $offset, $lat, $lon);
            foreach (['sunrise' => true, 'sunset' => false] as $key => $rising) {
                if (is_int($info[$key])) {
                    $events[$info[$key]] = $rising;
                }
            }
        }

        ksort($events);

        $isDay = true;
        foreach ($events as $time => $rising) {
            if ($time > $at) {
                break;
            }

            $isDay = $rising;
        }

        return $isDay;
    }
}
