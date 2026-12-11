<?php

declare(strict_types=1);

namespace Modules\PhpvmsAirsideTheme\Support;

use App\Models\Acars;
use App\Models\PirepEvent;
use App\Support\MapTrackSimplifier;
use Illuminate\Support\Carbon;

/**
 * What the PIREP summary tab draws: the flown track for the route map and the
 * event timeline. Same bounded queries as the map API's PIREP detail.
 */
final class PirepFlight
{
    /** Categories shown before the pilot asks for every event. */
    private const array KEY_CATEGORIES = ['phase', 'milestone', 'violation'];

    /**
     * The simplified flown path, oldest first.
     *
     * @return list<array{lat: float, lon: float}>
     */
    public static function track(string $pirepId): array
    {
        $points = Acars::query()
            ->forPirep($pirepId)
            ->flightPath()
            ->orderedBySimTime()
            ->limit(5000)
            ->get()
            ->map(static fn (Acars $point): array => [
                'lat'      => (float) $point->lat,
                'lon'      => (float) $point->lon,
                'altitude' => $point->altitude,
                'phase'    => $point->phase,
            ])
            ->all();

        return array_map(
            static fn (array $point): array => ['lat' => $point['lat'], 'lon' => $point['lon']],
            app(MapTrackSimplifier::class)->simplify($points),
        );
    }

    /**
     * Logged events in sim-time order. `key` marks phases, milestones and rule
     * violations, which the timeline shows by default.
     *
     * @return list<array{time: ?string, phase: ?string, category: ?string, text: string, key: bool}>
     */
    public static function timeline(string $pirepId): array
    {
        return PirepEvent::query()
            ->where('pirep_id', $pirepId)
            ->whereNotNull('log')
            ->where('log', '<>', '')
            ->orderBy('sim_time')
            ->orderBy('created_at')
            ->limit(200)
            ->get()
            ->map(static fn (PirepEvent $event): array => [
                'time'     => ($event->sim_time ? Carbon::parse($event->sim_time) : $event->created_at)?->format('H:i:s'),
                'phase'    => $event->phase,
                'category' => $event->category,
                'text'     => (string) $event->log,
                'key'      => in_array($event->category, self::KEY_CATEGORIES, true),
            ])
            ->all();
    }
}
