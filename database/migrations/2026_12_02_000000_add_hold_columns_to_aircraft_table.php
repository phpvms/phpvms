<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An aircraft can be held by any model (a bid, a module's trip) for one pilot,
 * optionally until a moment in time. Released bids remember when they let go.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->string('held_by_type')->nullable();
            $table->string('held_by_id', 36)->nullable();
            $table->unsignedInteger('held_for_user_id')->nullable();
            $table->timestamp('held_until')->nullable();

            $table->index(['held_by_type', 'held_by_id']);
        });

        Schema::table('bids', function (Blueprint $table): void {
            $table->timestamp('aircraft_released_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bids', function (Blueprint $table): void {
            $table->dropColumn('aircraft_released_at');
        });

        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropIndex(['held_by_type', 'held_by_id']);
            $table->dropColumn(['held_by_type', 'held_by_id', 'held_for_user_id', 'held_until']);
        });
    }
};
