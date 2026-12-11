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

    /** Positions passed to the simplifier, sampled across the whole flight. */
    private const int MAX_POINTS = 5000;

    /** Non-key events loaded for "Show all"; key events are always all loaded. */
    private const int MAX_OTHER_EVENTS = 200;

    /**
     * The simplified flown path, oldest first. A long flight is sampled evenly
     * across its whole track, keeping the first and last position.
     *
     * @return list<array{lat: float, lon: float}>
     */
    public static function track(string $pirepId): array
    {
        $query = Acars::query()->forPirep($pirepId)->flightPath();
        $total = (clone $query)->count();
        $step = max(1, (int) ceil($total / self::MAX_POINTS));

        $points = [];
        $index = 0;
        $last = null;

        foreach ($query->orderedBySimTime()->toBase()->select(['lat', 'lon', 'altitude_msl', 'phase'])->cursor() as $row) {
            $last = [
                'lat'      => (float) $row->lat,
                'lon'      => (float) $row->lon,
                'altitude' => (float) $row->altitude_msl,
                'phase'    => $row->phase,
            ];

            if ($index++ % $step === 0) {
                $points[] = $last;
                $last = null;
            }
        }

        if ($last !== null) {
            $points[] = $last;
        }

        return array_map(
            static fn (array $point): array => ['lat' => $point['lat'], 'lon' => $point['lon']],
            app(MapTrackSimplifier::class)->simplify($points),
        );
    }

    /**
     * Logged events in sim-time order, with the number logged. `key` marks
     * phases, milestones and rule violations, which the timeline shows by
     * default; those are all loaded, the others up to MAX_OTHER_EVENTS.
     *
     * @return array{events: list<array{time: ?string, phase: ?string, category: ?string, text: string, key: bool}>, total: int}
     */
    public static function timeline(string $pirepId): array
    {
        $logged = static fn () => PirepEvent::query()
            ->where('pirep_id', $pirepId)
            ->whereNotNull('log')
            ->where('log', '<>', '')
            ->orderBy('sim_time')
            ->orderBy('created_at');

        $key = $logged()->whereIn('category', self::KEY_CATEGORIES)->get();
        $other = $logged()
            ->where(static fn ($query) => $query->whereNotIn('category', self::KEY_CATEGORIES)->orWhereNull('category'))
            ->limit(self::MAX_OTHER_EVENTS)
            ->get();

        $events = $key->concat($other)
            ->sortBy(static fn (PirepEvent $event): array => [(string) $event->getRawOriginal('sim_time'), (string) $event->getRawOriginal('created_at')])
            ->values()
            ->map(static fn (PirepEvent $event): array => [
                'time'     => ($event->sim_time ? Carbon::parse($event->sim_time) : $event->created_at)?->format('H:i:s'),
                'phase'    => $event->phase,
                'category' => $event->category,
                'text'     => (string) $event->log,
                'key'      => in_array($event->category, self::KEY_CATEGORIES, true),
            ])
            ->all();

        return ['events' => $events, 'total' => $other->count() < self::MAX_OTHER_EVENTS ? count($events) : $logged()->count()];
    }
}
