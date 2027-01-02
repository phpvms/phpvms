<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an expense is charged per. Existing expenses stay a flat amount per flight.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('expenses') || Schema::hasColumn('expenses', 'charged_per')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table): void {
            $table->string('charged_per')->default('flight')->after('type');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('expenses') || !Schema::hasColumn('expenses', 'charged_per')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropColumn('charged_per');
        });
    }
};
