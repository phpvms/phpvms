<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    /**
     * The prices of the pirep when it was filed, so a later recalculation
     * doesn't move with today's prices.
     */
    public function up(): void
    {
        if (Schema::hasColumn('pirep_archive', 'finances')) {
            return;
        }

        Schema::table('pirep_archive', function (Blueprint $table): void {
            $table->json('finances')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pirep_archive', function (Blueprint $table): void {
            $table->dropColumn('finances');
        });
    }
};
