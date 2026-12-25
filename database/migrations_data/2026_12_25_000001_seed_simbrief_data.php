<?php

declare(strict_types=1);

use Database\Seeders\BaseDataSeeder;
use Illuminate\Database\Migrations\Migration;

return new class() extends Migration
{
    public function up(): void
    {
        // Updates and upgrades do not run BaseDataSeeder. Each method leaves existing data alone.
        $seeder = app(BaseDataSeeder::class);
        $seeder->createInitialSimBriefAirframes();
        $seeder->createInitialSimBriefLayouts();
    }
};
