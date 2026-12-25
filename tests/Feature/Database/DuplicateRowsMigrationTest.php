<?php

declare(strict_types=1);

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('double awards are cleaned up before they become unique', function (): void {
    $awards = require database_path('migrations/2026_12_25_100000_make_user_awards_unique.php');
    $awards->down();

    // MySQL commits on schema changes, so these rows are removed by hand.
    $pair = ['user_id' => 987654, 'award_id' => 987654];

    try {
        $first = DB::table('user_awards')->insertGetId($pair);
        DB::table('user_awards')->insert($pair);

        $awards->up();

        expect(DB::table('user_awards')->where($pair)->pluck('id')->all())->toBe([$first])
            ->and(fn () => DB::transaction(fn () => DB::table('user_awards')->insert($pair)))->toThrow(UniqueConstraintViolationException::class)
            ->and(Schema::hasIndex('pireps', ['state']))->toBeTrue()
            ->and(Schema::hasIndex('pireps', ['submitted_at']))->toBeTrue()
            ->and(Schema::hasIndex('acars', ['type']))->toBeTrue();
    } finally {
        DB::table('user_awards')->where($pair)->delete();
    }
});
