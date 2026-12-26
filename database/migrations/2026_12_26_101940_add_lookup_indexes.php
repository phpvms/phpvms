<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for lookups that scanned the whole table:
 * - journal_transactions: the finance widgets filter one journal set by a post_date range.
 * - pirep_comments: a PIREP's comments, read on the PIREP pages and lists.
 * - flights: restrict_to_company and the airline filters.
 * - pireps: the admin dashboard charts group a created_at range.
 */
return new class() extends Migration
{
    // Postgres builds an index without locking writes only outside a transaction.
    // MySQL and MariaDB do so by default.
    public $withinTransaction = false;

    /** @var list<array{string, list<string>}> */
    private const array INDEXES = [
        ['journal_transactions', ['journal_id', 'post_date']],
        ['pirep_comments', ['pirep_id']],
        ['flights', ['airline_id']],
        ['pireps', ['created_at']],
    ];

    /**
     * Single-column indexes that a composite above now covers, as its leading column.
     *
     * @var list<array{string, list<string>}>
     */
    private const array REPLACED = [
        ['journal_transactions', ['journal_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as [$table, $columns]) {
            // An interrupted concurrent build leaves an unusable index behind: build it again.
            $this->dropIfPresent($table, $columns);
            $this->create($table, $columns);
        }

        foreach (self::REPLACED as [$table, $columns]) {
            $this->dropIfPresent($table, $columns);
        }
    }

    public function down(): void
    {
        foreach (self::REPLACED as [$table, $columns]) {
            if (!Schema::hasIndex($table, $columns)) {
                $this->create($table, $columns);
            }
        }

        foreach (self::INDEXES as [$table, $columns]) {
            $this->dropIfPresent($table, $columns);
        }
    }

    /**
     * @param list<string> $columns
     */
    private function create(string $table, array $columns): void
    {
        // Postgres refuses a concurrent build inside a transaction, as when a test runs up() directly.
        $online = DB::transactionLevel() === 0;

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $online): void {
            $blueprint->index($columns)->online($online);
        });
    }

    /**
     * @param list<string> $columns
     */
    private function dropIfPresent(string $table, array $columns): void
    {
        if (Schema::hasIndex($table, $columns)) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->dropIndex($columns);
            });
        }
    }
};
