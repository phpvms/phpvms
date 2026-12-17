<?php

use App\Features\AircraftHolds\Actions\BackfillAircraftHolds;
use Illuminate\Database\Migrations\Migration;

/**
 * Data migration: a site that already blocks aircraft has bids, flight plans,
 * tours and flights that hold nothing yet. Record the holds they should have.
 * Does nothing while aircraft blocking is off (turning it on runs the same
 * backfill). Safe to run again.
 */
return new class() extends Migration
{
    public function up(): void
    {
        app(BackfillAircraftHolds::class)->handle();
    }
};
