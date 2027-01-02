<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A FIN is unique within an airline, and two airlines may use the same one. The
 * airline is on the subfleet, so no index on this table can hold that rule: the
 * admin forms and the CSV importers check it. The plain index serves the lookups.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropUnique(['fin']);
            $table->index('fin');
        });
    }

    public function down(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropIndex(['fin']);
            $table->unique('fin');
        });
    }
};
