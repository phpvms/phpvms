<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        // Fuel taken on after blocks off makes it negative; MySQL and MariaDB refuse that in an unsigned column
        Schema::table('pireps', function (Blueprint $table): void {
            $table->decimal('fuel_used')->nullable()->change();
        });
    }
};
