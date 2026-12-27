<?php

declare(strict_types=1);

namespace App\Features\Setup\Support;

use App\Features\Addons\Support\CoreTables;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Clears the zero dates (`0000-00-00`, or a zero month or day) a non-strict 7.x database holds.
 * MySQL and MariaDB refuse to rebuild a table that has one, so this runs before anything rebuilds.
 *
 * Only core tables and MyISAM tables (about to be converted) are touched: the database may be shared
 * with another application that stores zero dates on purpose.
 */
final class ZeroDateRepair
{
    // For a NOT NULL column whose row has no usable created_at. A day past the epoch is valid for TIMESTAMP in every time zone.
    private const string FALLBACK = "'1970-01-02'";

    /**
     * @param Closure(string): void $log
     */
    public function handle(Closure $log): void
    {
        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();
        $prefix = $connection->getTablePrefix();
        $core = array_map(static fn (string $table): string => strtolower($prefix.$table), CoreTables::all());

        $rows = $connection->select(
            "SELECT c.TABLE_NAME AS `table`, c.COLUMN_NAME AS `column`, c.DATA_TYPE AS `type`, c.IS_NULLABLE AS `nullable`, c.EXTRA AS `extra`, t.ENGINE AS `engine`
             FROM information_schema.COLUMNS c
             JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
             WHERE c.TABLE_SCHEMA = DATABASE() AND t.TABLE_TYPE = 'BASE TABLE' AND LEFT(c.TABLE_NAME, ?) = ?
             AND c.DATA_TYPE IN ('date', 'datetime', 'timestamp') AND c.EXTRA NOT LIKE '%GENERATED ALWAYS%'
             ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION",
            [strlen($prefix), $prefix]
        );

        $tables = [];
        foreach ($rows as $row) {
            if ($row->engine === 'MyISAM' || in_array(strtolower((string) $row->table), $core, true)) {
                $tables[(string) $row->table][(string) $row->column] = $row;
            }
        }

        foreach ($tables as $table => $columns) {
            // Table and column names come from information_schema and already carry the prefix.
            $from = $grammar->wrap($table);
            $zero = static fn (string $column): string => sprintf('(MONTH(%1$s) = 0 OR DAYOFMONTH(%1$s) = 0)', $grammar->wrap($column));

            // One scan per table counts every column.
            $counts = (array) $connection->selectOne('SELECT '.implode(', ', array_map(
                static fn (string $column): string => sprintf('SUM(%s) AS %s', $zero($column), $grammar->wrap($column)),
                array_keys($columns)
            )).' FROM '.$from);
            $found = array_filter($counts);

            if ($found === []) {
                continue;
            }

            $set = [];
            foreach ($columns as $column => $info) {
                $name = $grammar->wrap($column);

                if (isset($found[$column])) {
                    $value = $info->nullable === 'YES' ? 'NULL' : $this->replacement($columns, $column, $zero, $grammar->wrap('created_at'));
                    $set[] = sprintf('%s = IF(%s, %s, %s)', $name, $zero($column), $value, $name);
                } elseif (str_contains(strtolower((string) $info->extra), 'on update')) {
                    // Keep MariaDB from stamping the row with the time of the repair.
                    $set[] = $name.' = '.$name;
                }
            }

            $connection->update('UPDATE '.$from.' SET '.implode(', ', $set).' WHERE '.implode(' OR ', array_map($zero, array_keys($found))));

            foreach ($found as $column => $count) {
                $log(sprintf('Repaired %d zero date(s) in %s.%s', $count, $table, $column));
            }
        }
    }

    /**
     * The row's own creation time where it has one: the closest thing to when a posting or event date was meant.
     *
     * @param array<string, object>   $columns
     * @param Closure(string): string $zero
     */
    private function replacement(array $columns, string $column, Closure $zero, string $createdAt): string
    {
        if ($column === 'created_at' || !isset($columns['created_at'])) {
            return self::FALLBACK;
        }

        return sprintf('IF(%1$s IS NULL OR %2$s, %3$s, %1$s)', $createdAt, $zero('created_at'), self::FALLBACK);
    }
}
