<?php

use App\Enums\AwardTrigger;
use App\Models\Award;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Data migration: turn awards that use the bundled Awards module's classes into
 * rules-based awards, so they keep working once that module leaves core.
 *
 * The class names are strings because the classes may already be gone. An award
 * whose parameter the class could never grant on is left as it is and logged.
 * There is no `down()`: the rules replace the class.
 */
return new class() extends Migration
{
    private const string FLIGHTS = 'Modules\Awards\Awards\PilotFlightAwards';

    private const string FLIGHT_TIME = 'Modules\Awards\Awards\PilotHoursAwards';

    private const string ROUTE = 'Modules\Awards\Awards\FlightRouteAwards';

    public function up(): void
    {
        Award::withTrashed()
            ->whereIn('ref_model_type', [self::FLIGHTS, self::FLIGHT_TIME, self::ROUTE])
            ->whereDoesntHave('rule')
            ->lazyById()
            ->each(function (Award $award): void {
                $params = trim((string) $award->ref_model_params);

                $rule = match ($award->ref_model_type) {
                    self::FLIGHTS     => $this->flights($params),
                    self::FLIGHT_TIME => $this->flightTime($params),
                    self::ROUTE       => $this->route($params),
                    default           => null,
                };

                if ($rule === null) {
                    Log::warning("Award {$award->id} was not converted to rules: \"{$params}\" is not a valid parameter for {$award->ref_model_type}.");

                    return;
                }

                DB::transaction(function () use ($award, $rule): void {
                    $award->saveConditionsTree([(string) Str::uuid() => $rule]);
                    $award->update([
                        'ref_model_type'   => null,
                        'ref_model_params' => null,
                        // The classes only ever ran when a PIREP was accepted
                        'trigger' => AwardTrigger::Pirep,
                    ]);
                });
            });
    }

    /** @return array<string, mixed>|null */
    private function flights(string $params): ?array
    {
        // The class fell back to 100 flights on an empty or zero parameter
        if ($params === '' || $params === '0') {
            $params = '100';
        }

        return is_numeric($params) ? $this->atLeast('flights', (int) ceil((float) $params)) : null;
    }

    /** @return array<string, mixed>|null */
    private function flightTime(string $params): ?array
    {
        return is_numeric($params) ? $this->atLeast('flight_time', (int) $params) : null;
    }

    /** @return array<string, mixed>|null */
    private function route(string $params): ?array
    {
        $airports = array_map(trim(...), explode(':', strtoupper($params)));
        $departure = $airports[0];
        $arrival = $airports[1] ?? '';

        if ($departure === '' || $arrival === '') {
            return null;
        }

        return [
            'type' => 'pireps',
            'data' => [
                'operator' => 'count',
                'settings' => [
                    'pirepRules' => [
                        (string) Str::uuid() => $this->airport('dpt_airport_id', $departure),
                        (string) Str::uuid() => $this->airport('arr_airport_id', $arrival),
                    ],
                    'comparison' => 'atLeast',
                    'count'      => 1,
                    // The class only looked at the PIREP being accepted
                    'thisPirep' => true,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function atLeast(string $column, int $number): array
    {
        return ['type' => $column, 'data' => ['operator' => 'isMin', 'settings' => ['number' => $number]]];
    }

    /** @return array<string, mixed> */
    private function airport(string $column, string $id): array
    {
        return ['type' => $column, 'data' => ['operator' => 'is', 'settings' => ['value' => $id]]];
    }
};
