<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    // Postgres builds an index without locking writes only outside a transaction.
    // MySQL and MariaDB do so by default.
    public $withinTransaction = false;

    private const array INDEXES = [
        ['pireps', 'state'],
        ['pireps', 'submitted_at'],
        ['acars', 'type'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as [$table, $column]) {
            // An interrupted concurrent build leaves an unusable index behind: build it again.
            $this->dropIfPresent($table, $column);

            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->index($column)->online();
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as [$table, $column]) {
            $this->dropIfPresent($table, $column);
        }
    }

    private function dropIfPresent(string $table, string $column): void
    {
        if (Schema::hasIndex($table, [$column])) {
            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->dropIndex([$column]);
            });
        }
    }
};
