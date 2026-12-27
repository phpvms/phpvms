<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

afterEach(function (): void {
    // DDL and TRUNCATE commit on MySQL, so the rollback cannot undo this test
    if (DB::connection()->getDriverName() !== 'sqlite') {
        Schema::dropIfExists('modules');
        RefreshDatabaseState::$migrated = false;
    }
});

test('only the upgrade from phpvms 7 empties the job queue', function (): void {
    User::factory()->create();
    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => 0, 'created_at' => 0]);
    $migration = require database_path('migrations/2026_05_04_000000_mark_upgrade_from_phpvms_7.php');

    // A phpvms 8 site has no modules table
    Schema::dropIfExists('modules');
    $migration->up();
    expect(DB::table('jobs')->count())->toBe(1);

    Schema::create('modules', fn ($table) => $table->id());
    $migration->up();
    expect(DB::table('jobs')->count())->toBe(0);
});
