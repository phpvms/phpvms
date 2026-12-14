<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('adds the detail columns and backfills existing news as private and published', function (): void {
    $migration = require database_path('migrations/2026_12_14_000001_add_detail_columns_to_news.php');

    $migration->down();

    expect(Schema::hasColumn('news', 'slug'))->toBeFalse()
        ->and(Schema::hasColumn('news', 'public'))->toBeFalse()
        ->and(Schema::hasColumn('news', 'published_at'))->toBeFalse();

    $userId = User::factory()->create()->id;
    $base = now()->subDays(4)->startOfSecond();

    DB::table('news')->insert([
        ['user_id' => $userId, 'subject' => 'Hello World', 'body' => 'One', 'created_at' => $base, 'updated_at' => $base],
        ['user_id' => $userId, 'subject' => 'Hello World', 'body' => 'Two', 'created_at' => $base->copy()->addDay(), 'updated_at' => $base],
        ['user_id' => $userId, 'subject' => 'Hello World', 'body' => 'Three', 'created_at' => $base->copy()->addDays(2), 'updated_at' => $base],
        ['user_id' => $userId, 'subject' => 'Other Story', 'body' => 'Four', 'created_at' => $base->copy()->addDays(3), 'updated_at' => $base],
    ]);

    $migration->up();

    $rows = DB::table('news')->orderBy('id')->get();

    expect($rows->pluck('slug')->all())->toBe([
        'hello-world',
        'hello-world-2',
        'hello-world-3',
        'other-story',
    ]);

    foreach ($rows as $row) {
        expect((bool) $row->public)->toBeFalse()
            ->and($row->published_at)->not->toBeNull()
            ->and(Carbon::parse((string) $row->published_at)->equalTo(Carbon::parse((string) $row->created_at)))->toBeTrue();
    }

    expect(Schema::hasColumn('news', 'slug'))->toBeTrue()
        ->and(Schema::hasColumn('news', 'public'))->toBeTrue()
        ->and(Schema::hasColumn('news', 'published_at'))->toBeTrue();
});
