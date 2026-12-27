<?php

declare(strict_types=1);

namespace App\Features\Setup\Support;

use App\Features\Addons\Support\CoreTables;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Clears the zero dates a non-strict 7.x connection wrote into core tables.
 * MySQL and MariaDB refuse to rebuild a table that has one, so this runs before anything rebuilds.
 */
final class ZeroDateRepair
{
    /**
     * @param Closure(string): void $log
     */
    public function handle(Closure $log): void
    {
        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();
        $tables = array_map(static fn (string $table): string => $connection->getTablePrefix().$table, CoreTables::all());

        $columns = $connection->select(
            "SELECT TABLE_NAME AS `table`, COLUMN_NAME AS `column`, IS_NULLABLE AS `nullable`
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('date', 'datetime', 'timestamp')
             AND TABLE_NAME IN (".implode(', ', array_fill(0, count($tables), '?')).')',
            $tables
        );

        // One UPDATE per table: one per column scans the large tables several times.
        foreach (collect($columns)->groupBy('table') as $table => $dates) {
            $set = [];
            $where = [];
            foreach ($dates as $date) {
                $name = $grammar->wrap($date->column);
                // MONTH() rather than a comparison with a zero date, which strict mode rejects.
                $zero = sprintf('MONTH(%s) = 0', $name);
                // A day past the epoch is valid for TIMESTAMP in every time zone.
                $set[] = sprintf('%s = IF(%s, %s, %1$s)', $name, $zero, $date->nullable === 'YES' ? 'NULL' : "'1970-01-02'");
                $where[] = $zero;
            }

            $count = $connection->update('UPDATE '.$grammar->wrap($table).' SET '.implode(', ', $set).' WHERE '.implode(' OR ', $where));

            if ($count > 0) {
                $log(sprintf('Repaired zero dates in %d row(s) of %s', $count, $table));
            }
        }
    }
}
