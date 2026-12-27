<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Give the column back to 8.0-dev sites that already dropped it.
 * No down(): a rollback would delete the values of a phpvms 7 site.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('aircraft', 'simbrief_type')) {
            Schema::table('aircraft', function (Blueprint $table): void {
                $table->string('simbrief_type', 25)->nullable();
            });
        }
    }
};
