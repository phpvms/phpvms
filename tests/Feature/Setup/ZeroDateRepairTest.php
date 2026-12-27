<?php

declare(strict_types=1);

use App\Features\Setup\Support\ZeroDateRepair;
use Illuminate\Support\Facades\DB;

/** Writes what a non-strict 7.x connection accepted. */
function asSevenX(Closure $write): void
{
    $mode = DB::scalar('SELECT @@SESSION.sql_mode');
    DB::statement("SET SESSION sql_mode = ''");
    $write();
    DB::statement('SET SESSION sql_mode = ?', [$mode]);
}

// CREATE and ALTER commit the test transaction, so the rows are removed by hand.
afterEach(function (): void {
    if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
        DB::connection()->setTablePrefix('');
        DB::table('journal_transactions')->where('id', 'zero-date')->delete();
        DB::statement('DROP TABLE IF EXISTS other_app, pv_journal_transactions');
    }
});

test('clears zero dates so a core table can be rebuilt, and leaves other tables alone', function (): void {
    DB::statement('CREATE TABLE other_app (seen datetime NOT NULL) ENGINE=InnoDB');
    asSevenX(function (): void {
        DB::table('journal_transactions')->insert([
            'id'        => 'zero-date', 'journal_id' => 1, 'credit' => 1, 'created_at' => '2026-03-04 05:06:07',
            'post_date' => '0000-00-00', 'updated_at' => '2026-00-12 10:00:00',
        ]);
        DB::table('other_app')->insert(['seen' => '0000-00-00 00:00:00']);
    });
    $log = [];

    new ZeroDateRepair()->handle(function (string $line) use (&$log): void {
        $log[] = $line;
    });
    DB::statement('ALTER TABLE journal_transactions ENGINE=InnoDB, ALGORITHM=COPY');

    $row = DB::table('journal_transactions')->where('id', 'zero-date')->first();
    // NOT NULL takes the row's creation date; a nullable column is emptied.
    expect($row->post_date)->toBe('2026-03-04')
        ->and($row->updated_at)->toBeNull()
        ->and(DB::table('other_app')->value('seen'))->toBe('0000-00-00 00:00:00')
        ->and($log)->toContain('Repaired 1 zero date(s) in journal_transactions.post_date', 'Repaired 1 zero date(s) in journal_transactions.updated_at');
})->skip(fn (): bool => !in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true), 'MySQL/MariaDB only');

test("finds core tables behind this site's table prefix", function (): void {
    DB::statement('CREATE TABLE pv_journal_transactions (post_date date NOT NULL, created_at datetime NULL) ENGINE=InnoDB');
    asSevenX(fn () => DB::statement("INSERT INTO pv_journal_transactions (post_date) VALUES ('0000-00-00')"));
    DB::connection()->setTablePrefix('pv_');

    new ZeroDateRepair()->handle(function (string $line): void {});

    // No creation time on the row, so the fallback day.
    expect(DB::table('journal_transactions')->value('post_date'))->toBe('1970-01-02');
})->skip(fn (): bool => !in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true), 'MySQL/MariaDB only');
