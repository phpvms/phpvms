<?php

declare(strict_types=1);

use App\Enums\AwardTrigger;
use App\Enums\PirepState;
use App\Enums\UserState;
use App\Events\ProcessAward;
use App\Models\Airport;
use App\Models\Award;
use App\Models\AwardRule;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use App\Services\Awards\AwardRunService;
use Filament\QueryBuilder\Constraints\Constraint;
use Illuminate\Support\Facades\Log;

// Strings, not ::class: an upgraded site has these rows without the classes.
const LEGACY_FLIGHTS_AWARD = 'Modules\Awards\Awards\PilotFlightAwards';
const LEGACY_HOURS_AWARD = 'Modules\Awards\Awards\PilotHoursAwards';
const LEGACY_ROUTE_AWARD = 'Modules\Awards\Awards\FlightRouteAwards';

function convertLegacyAwards(): void
{
    (require base_path('database/migrations_data/2027_01_02_000000_convert_legacy_awards_to_rules.php'))->up();
}

function legacyAward(string $class, int|string|null $params, array $attributes = []): Award
{
    return Award::factory()->create([
        'ref_model_type'   => $class,
        'ref_model_params' => $params,
        'active'           => 1,
        ...$attributes,
    ]);
}

/** Accepts a PIREP's worth of awards: the PIREP is the pilot's latest one. */
function processAwardsFor(User $user, ?Pirep $pirep = null): void
{
    if ($pirep instanceof Pirep) {
        $user->update(['last_pirep_id' => $pirep->id]);
    }

    event(new ProcessAward($user->fresh()));
}

function holdsAward(Award $award, User $user): bool
{
    return UserAward::where(['award_id' => $award->id, 'user_id' => $user->id])->exists();
}

it('converts a flight count award', function (int|string|null $params, int $threshold): void {
    $award = legacyAward(LEGACY_FLIGHTS_AWARD, $params);

    convertLegacyAwards();

    $below = User::factory()->create(['flights' => $threshold - 1]);
    $at = User::factory()->create(['flights' => $threshold]);
    processAwardsFor($below);
    processAwardsFor($at);

    expect($award->refresh()->ref_model_type)->toBeNull()
        ->and(holdsAward($award, $below))->toBeFalse()
        ->and(holdsAward($award, $at))->toBeTrue();
})->with([
    'a count'                       => ['25', 25],
    'a fraction rounds up'          => ['10.5', 11],
    'no count means 100'            => [null, 100],
    'zero means 100, as it used to' => ['0', 100],
]);

it('converts a flight time award, in minutes', function (): void {
    $award = legacyAward(LEGACY_HOURS_AWARD, '600');

    convertLegacyAwards();

    $below = User::factory()->create(['flight_time' => 599]);
    $at = User::factory()->create(['flight_time' => 600]);
    processAwardsFor($below);
    processAwardsFor($at);

    expect($award->refresh()->ref_model_type)->toBeNull()
        ->and(holdsAward($award, $below))->toBeFalse()
        ->and(holdsAward($award, $at))->toBeTrue();
});

it('converts a route award, for the accepted PIREP only', function (string $params): void {
    foreach (['KJFK', 'KLAX'] as $icao) {
        Airport::factory()->create(['id' => $icao, 'icao' => $icao]);
    }

    $award = legacyAward(LEGACY_ROUTE_AWARD, $params);

    convertLegacyAwards();

    $user = User::factory()->create();
    $accepted = ['user_id' => $user->id, 'state' => PirepState::ACCEPTED];
    $route = Pirep::factory()->create([...$accepted, 'dpt_airport_id' => 'KJFK', 'arr_airport_id' => 'KLAX']);
    $return = Pirep::factory()->create([...$accepted, 'dpt_airport_id' => 'KLAX', 'arr_airport_id' => 'KJFK']);

    // The route is on file, but it is not the PIREP being accepted.
    processAwardsFor($user, $return);
    expect(holdsAward($award, $user))->toBeFalse();

    processAwardsFor($user, $route);
    expect($award->refresh()->ref_model_type)->toBeNull()
        ->and(holdsAward($award, $user))->toBeTrue();
})->with([
    'plain'          => ['KJFK:KLAX'],
    'lower case'     => ['kjfk:klax '],
    'trailing colon' => ['KJFK:KLAX:'],
]);

it('grants a converted route award to nobody when it runs without a PIREP', function (): void {
    $award = legacyAward(LEGACY_ROUTE_AWARD, 'KJFK:KLAX');
    User::factory()->count(2)->create(['state' => UserState::ACTIVE]);

    convertLegacyAwards();

    // What the "Run now" button does
    expect(app(AwardRunService::class)->run($award->refresh(), grant: true))->toBeEmpty()
        ->and(UserAward::count())->toBe(0);
});

it('stores a tree the award editor can open', function (string $class, string $params): void {
    $award = legacyAward($class, $params);

    convertLegacyAwards();

    $award->refresh();
    $names = array_map(fn (Constraint $constraint): string => $constraint->getName(), AwardRunService::constraints($award));

    expect($award->trigger)->toBe(AwardTrigger::Pirep)
        ->and($award->ref_model_params)->toBeNull()
        ->and(AwardRule::isWellFormedTree($award->rule->conditions, $names))->toBeTrue();

    AwardRunService::assertCompiles($award, $award->rule->conditions);
})->with([
    'flights' => [LEGACY_FLIGHTS_AWARD, '25'],
    'hours'   => [LEGACY_HOURS_AWARD, '600'],
    'route'   => [LEGACY_ROUTE_AWARD, 'KJFK:KLAX'],
]);

it('leaves an award it cannot convert and logs it', function (string $class, ?string $params): void {
    Log::spy();
    $award = legacyAward($class, $params);

    convertLegacyAwards();

    expect($award->refresh()->ref_model_type)->toBe($class)
        ->and($award->ref_model_params)->toBe($params)
        ->and($award->rule)->toBeNull();

    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message): bool => str_contains($message, (string) $award->id)
    );
})->with([
    'flights, not a number' => [LEGACY_FLIGHTS_AWARD, 'many'],
    'hours, empty'          => [LEGACY_HOURS_AWARD, null],
    'route, one airport'    => [LEGACY_ROUTE_AWARD, 'KJFK'],
    'route, no arrival'     => [LEGACY_ROUTE_AWARD, 'KJFK:'],
    'route, empty'          => [LEGACY_ROUTE_AWARD, null],
]);

it('leaves awards from other addons alone', function (): void {
    $award = legacyAward('Modules\Custom\Awards\BestLanding', '5');

    convertLegacyAwards();

    expect($award->refresh()->ref_model_type)->toBe('Modules\Custom\Awards\BestLanding')
        ->and($award->rule)->toBeNull();
});

it('converts inactive and deleted awards without enabling them', function (): void {
    $inactive = legacyAward(LEGACY_FLIGHTS_AWARD, '5', ['active' => 0]);
    $deleted = legacyAward(LEGACY_FLIGHTS_AWARD, '5');
    $deleted->delete();

    convertLegacyAwards();

    expect($inactive->refresh()->rule)->not->toBeNull()
        ->and((bool) $inactive->active)->toBeFalse()
        ->and($deleted->refresh()->rule)->not->toBeNull()
        ->and($deleted->trashed())->toBeTrue();
});

it('keeps rules an admin already wrote, and can run twice', function (): void {
    $ruled = Award::factory()->rules()->create(['ref_model_type' => LEGACY_FLIGHTS_AWARD, 'ref_model_params' => '5']);
    $ruled->update(['ref_model_type' => LEGACY_FLIGHTS_AWARD]);

    $before = $ruled->rule->conditions;
    $legacy = legacyAward(LEGACY_FLIGHTS_AWARD, '5');

    convertLegacyAwards();
    $converted = $legacy->refresh()->rule->conditions;
    convertLegacyAwards();

    expect($ruled->refresh()->rule->conditions)->toEqual($before) // MySQL reorders JSON keys
        ->and($legacy->refresh()->rule->conditions)->toEqual($converted)
        ->and(AwardRule::count())->toBe(2);
});
