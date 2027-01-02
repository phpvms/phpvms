<?php

declare(strict_types=1);

namespace App\Features\Addons\Actions;

use App\Exceptions\AddonTablesPartlyDroppedException;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Drops an addon's declared tables, ignoring any that do not exist.
 *
 * Not final: tests mock it to force a failed uninstall.
 */
class DropAddonTables
{
    /**
     * Reverse declared order with foreign keys off, so references between the
     * addon's own tables do not block the drop.
     *
     * A failure before any table is dropped stops there and is rethrown as is:
     * nothing was lost. After that the data cannot be put back, so the other
     * tables are still attempted and the failure is reported at the end.
     *
     * @param  list<string> $tables
     * @return list<string> the tables that existed and were dropped
     *
     * @throws AddonTablesPartlyDroppedException when it failed after a table was dropped
     */
    public function handle(array $tables): array
    {
        if ($tables === []) {
            return [];
        }

        $schema = Schema::connection(config('database.default'));
        $dropped = [];
        $notDropped = [];
        $failure = null;

        $schema->disableForeignKeyConstraints();

        foreach (array_reverse($tables) as $table) {
            try {
                if (!$schema->hasTable($table)) {
                    continue;
                }

                $schema->dropIfExists($table);
                $dropped[] = $table;
            } catch (Throwable $throwable) {
                $failure ??= $throwable;
                $notDropped[] = $table;

                if ($dropped === []) {
                    break;
                }
            }
        }

        try {
            $schema->enableForeignKeyConstraints();
        } catch (Throwable $throwable) {
            $failure ??= $throwable;
        }

        if ($failure instanceof Throwable) {
            throw $dropped === [] ? $failure : new AddonTablesPartlyDroppedException($dropped, $notDropped, $failure);
        }

        return $dropped;
    }
}
