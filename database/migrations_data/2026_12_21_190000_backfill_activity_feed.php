<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Data migration: fill the new activity feed with the last two weeks on
 * upgrade, so the feed is not empty until an admin runs the command by hand. Safe to run
 * again: the feed's unique key skips entries that exist.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Artisan::call('phpvms:backfill-activity-feed');
    }
};
