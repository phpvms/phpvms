<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

dataset('lookup indexes', [
    'journal transactions by journal and date' => ['journal_transactions', ['journal_id', 'post_date']],
    'pirep comments by pirep'                  => ['pirep_comments', ['pirep_id']],
    'flights by airline'                       => ['flights', ['airline_id']],
    'pireps by creation date'                  => ['pireps', ['created_at']],
]);

beforeEach(function (): void {
    $this->migration = require database_path('migrations/2026_12_26_101940_add_lookup_indexes.php');
});

it('adds the index and removes it on rollback', function (string $table, array $columns): void {
    expect(Schema::hasIndex($table, $columns))->toBeTrue();

    $this->migration->down();

    expect(Schema::hasIndex($table, $columns))->toBeFalse();

    $this->migration->up();

    expect(Schema::hasIndex($table, $columns))->toBeTrue();
})->with('lookup indexes');

it('is safe to run twice', function (): void {
    $this->migration->up();
    $this->migration->up();

    expect(Schema::hasIndex('journal_transactions', ['journal_id', 'post_date']))->toBeTrue();
});
