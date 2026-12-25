<?php

declare(strict_types=1);

use App\Models\Flight;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    $this->migration = require database_path('migrations/2026_08_10_210000_add_unique_user_flight_to_bids.php');
    $this->migration->down();

    $this->user = User::factory()->create();
    $this->flight = Flight::factory()->create(['airline_id' => $this->user->airline_id]);
});

it('keeps the newest of duplicate bids and goes on', function (): void {
    $row = ['user_id' => $this->user->id, 'flight_id' => $this->flight->id, 'aircraft_id' => null, 'created_at' => now(), 'updated_at' => now()];
    DB::table('bids')->insert($row);
    $newest = DB::table('bids')->insertGetId($row);

    $this->migration->up();

    expect(DB::table('bids')->pluck('id')->all())->toBe([$newest])
        ->and(Schema::hasIndex('bids', 'bids_user_flight_unique'))->toBeTrue();
});

it('adds and rolls back the pilot-flight unique constraint', function (): void {
    $this->migration->up();
    DB::table('bids')->insert([
        'user_id'     => $this->user->id,
        'flight_id'   => $this->flight->id,
        'aircraft_id' => null,
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    $insertDuplicate = fn () => DB::table('bids')->insert([
        'user_id'     => $this->user->id,
        'flight_id'   => $this->flight->id,
        'aircraft_id' => null,
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    if (DB::getDriverName() === 'pgsql') {
        $insertDuplicate = fn () => DB::transaction($insertDuplicate);
    }

    expect($insertDuplicate)->toThrow(QueryException::class);

    $this->migration->down();
    DB::table('bids')->insert([
        'user_id'     => $this->user->id,
        'flight_id'   => $this->flight->id,
        'aircraft_id' => null,
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);
    expect(DB::table('bids')->count())->toBe(2);
});
