<?php

use App\Enums\PirepFieldSource;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Models\Flight;
use App\Models\Navdata;
use App\Models\Pirep;
use App\Models\PirepField;
use App\Models\PirepFieldValue;
use App\Models\PirepPosition;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function queriesFor(string $url): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->getJson($url)->assertOk();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

test('a PIREP list has the same custom fields without queries per PIREP', function (): void {
    $user = User::factory()->create();
    apiAs($user);

    foreach (['Gate' => PirepFieldSource::BOTH, 'Network' => PirepFieldSource::ACARS, 'Remarks' => PirepFieldSource::MANUAL] as $name => $source) {
        PirepField::create(['name' => $name, 'pirep_source' => $source]);
    }

    $make = function () use ($user): Pirep {
        $pirep = Pirep::factory()->create(['user_id' => $user->id, 'source' => PirepSource::ACARS]);
        PirepFieldValue::create(['pirep_id' => $pirep->id, 'name' => 'Extra', 'value' => 'x', 'source' => 1]);

        return $pirep;
    };

    $pirep = $make();
    test()->getJson('/api/user/pireps')->assertOk();
    $one = queriesFor('/api/user/pireps');

    $make();
    $make();

    expect(queriesFor('/api/user/pireps'))->toBe($one);

    // The single PIREP still loads its fields by itself
    $listed = collect(test()->getJson('/api/user/pireps')->json('data'))->firstWhere('id', $pirep->id)['fields'];
    expect($listed)->toBe(['Extra' => 'x', 'Gate' => '', 'Network' => ''])
        ->and(test()->getJson('/api/pireps/'.$pirep->id)->json('data.fields'))->toBe($listed);
});

test('the live flights list has no query per pilot', function (): void {
    apiAs(User::factory()->create());

    $fly = function (): void {
        $pirep = Pirep::factory()->create(['state' => PirepState::IN_PROGRESS]);
        PirepPosition::factory()->create(['pirep_id' => $pirep->id, 'user_id' => $pirep->user_id]);
    };

    $fly();
    test()->getJson('/api/acars')->assertOk();
    $one = queriesFor('/api/acars');

    $fly();
    $fly();

    expect(queriesFor('/api/acars'))->toBe($one);
});

test('a flight route leaves out what is not in the navigation data', function (): void {
    apiAs(User::factory()->create());
    [$first, $second] = Navdata::factory()->count(2)->create();
    $flight = Flight::factory()->create(['route' => "{$second->id} DCT {$first->id}"]);

    $route = test()->getJson('/api/flights/'.$flight->id.'/route')->assertOk()->json('data');

    expect(array_column($route, 'id'))->toBe([$second->id, $first->id]);
});

test('a SimBrief username is shown to its owner only', function (): void {
    $owner = User::factory()->create(['simbrief_username' => 'owner']);

    apiAs($owner);
    expect(test()->getJson('/api/user')->json('data.simbrief_username'))->toBe('owner');

    apiAsToken($owner);
    expect(test()->getJson('/api/user')->json('data.simbrief_username'))->toBe('owner');

    test()->flushHeaders();
    app('auth')->forgetGuards();
    apiAs(User::factory()->create());
    expect(test()->getJson('/api/users/'.$owner->id)->assertOk()->json('data'))->toHaveKey('simbrief_username', null);
});
