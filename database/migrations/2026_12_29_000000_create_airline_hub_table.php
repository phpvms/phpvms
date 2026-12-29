<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which airlines use which hubs. A hub with no rows is open to every airline.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('airline_hub', function (Blueprint $table): void {
            $table->unsignedInteger('airline_id');

            // Same width and collation as airports.id. No foreign key: installs
            // differ in that column's history, and AirportObserver cleans up.
            $airportId = $table->string('airport_id', 16);
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $airportId->collation('utf8mb4_bin');
            }

            $table->primary(['airline_id', 'airport_id']);
            $table->index('airport_id');

            $table->foreign('airline_id')->references('id')->on('airlines')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airline_hub');
    }
};
