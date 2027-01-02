<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Fare overrides were text ("50" or "50%"). Store a number and its type instead.
 * A signed percentage is a change: "+10%" becomes 110 percent.
 *
 * Each column is filled next to the old one before the old one goes, so a run
 * cut short (MySQL cannot roll back DDL) picks up where it stopped.
 */
return new class() extends Migration
{
    private const array TABLES = ['flight_fare', 'subfleet_fare'];

    private const array FIELDS = ['price', 'cost', 'capacity'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            foreach (self::FIELDS as $field) {
                $this->split($table, $field);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            foreach (self::FIELDS as $field) {
                $this->join($table, $field);
            }
        }
    }

    private function split(string $table, string $field): void
    {
        $new = $field.'_new';

        if (!Schema::hasColumn($table, $field.'_type')) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string($field.'_type', 10)->default('amount'));
        }

        if (Schema::hasColumn($table, $field)) {
            if (!$this->isText($table, $field)) {
                return;
            }

            if (!Schema::hasColumn($table, $new)) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->decimal($new, 12, 4)->nullable());
            }

            // By distinct value, with an index to find its rows: flight_fare can
            // hold a row per flight and fare.
            $this->addIndex($table, $field);

            foreach (DB::table($table)->whereNotNull($field)->distinct()->pluck($field) as $text) {
                [$value, $type] = $this->parse((string) $text);

                DB::table($table)->where($field, $text)->update([$new => $value, $field.'_type' => $type]);

                if ($value === null && trim((string) $text) !== '') {
                    // Counted, because MySQL reports changed rows and these may not change.
                    $rows = DB::table($table)->where($field, $text)->count();
                    Log::warning(sprintf('Fare override "%s" in %s.%s is not a valid number; %d row(s) now inherit the value.', $text, $table, $field, $rows));
                }
            }

            // SQLite refuses to drop an indexed column.
            $this->dropIndex($table, $field);
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($field));
        }

        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($new, $field));
    }

    private function join(string $table, string $field): void
    {
        $old = $field.'_old';

        if (Schema::hasColumn($table, $field)) {
            if (!$this->isText($table, $field)) {
                if (!Schema::hasColumn($table, $old)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string($old)->nullable());
                }

                $this->addIndex($table, $field);

                foreach (DB::table($table)->whereNotNull($field)->select([$field, $field.'_type'])->distinct()->get() as $row) {
                    $text = rtrim(rtrim(number_format((float) $row->{$field}, 4, '.', ''), '0'), '.');

                    DB::table($table)
                        ->where($field, $row->{$field})
                        ->where($field.'_type', $row->{$field.'_type'})
                        ->update([$old => $row->{$field.'_type'} === 'percent' ? $text.'%' : $text]);
                }

                $this->dropIndex($table, $field);
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($field));
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($old, $field));
            }
        } else {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($old, $field));
        }

        if (Schema::hasColumn($table, $field.'_type')) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($field.'_type'));
        }
    }

    /** Only for the length of the run; subfleet_fare is too small to need one. */
    private function addIndex(string $table, string $field): void
    {
        $index = $table.'_'.$field.'_split';

        if ($table === 'flight_fare' && !Schema::hasIndex($table, $index)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($field, $index));
        }
    }

    private function dropIndex(string $table, string $field): void
    {
        $index = $table.'_'.$field.'_split';

        if (Schema::hasIndex($table, $index)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($index));
        }
    }

    private function isText(string $table, string $field): bool
    {
        $type = strtolower(Schema::getColumnType($table, $field));

        return str_contains($type, 'char') || str_contains($type, 'text');
    }

    /** @return array{float|null, string} */
    private function parse(string $text): array
    {
        $text = trim($text);
        $isPercent = str_ends_with($text, '%');
        $number = $isPercent ? rtrim(substr($text, 0, -1)) : $text;

        if (!is_numeric($number)) {
            return [null, 'amount'];
        }

        $value = (float) $number;
        if ($isPercent && in_array($number[0], ['+', '-'], true)) {
            $value += 100;
        }

        if ($value < 0 || $value > 99999999.9999) {
            return [null, 'amount'];
        }

        return [round($value, 4), $isPercent ? 'percent' : 'amount'];
    }
};
