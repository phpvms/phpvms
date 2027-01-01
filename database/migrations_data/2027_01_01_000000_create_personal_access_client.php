<?php

declare(strict_types=1);

use Database\Seeders\PassportSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Data migration: a site updated from before Passport has no personal access client,
 * because only fresh installs ran PassportSeeder. Creating a token then failed.
 */
return new class() extends Migration
{
    public function up(): void
    {
        app(PassportSeeder::class)->run();
    }
};
