<?php

use App\Enums\FlightType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Data migration: phpvms 7 stored flight types such as `0` that no page can show.
 */
return new class() extends Migration
{
    public function up(): void
    {
        // MySQL and MariaDB compare without case, but the enum does not.
        $column = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) ? DB::raw('BINARY flight_type') : 'flight_type';

        foreach (['flights', 'pireps'] as $table) {
            $changed = DB::table($table)
                ->whereNotIn($column, array_column(FlightType::cases(), 'value'))
                ->update(['flight_type' => FlightType::SCHED_PAX->value]);

            Log::info("Set an unknown flight type to J on {$changed} rows of {$table}.");
        }
    }
};
