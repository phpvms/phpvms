<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use League\ISO3166\ISO3166;

/**
 * Admin-editable country list, keyed on the lowercase ISO 3166-1 alpha-2 code
 * and seeded once from the `league/iso3166` package.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table): void {
            $table->string('code', 2)->primary();
            $table->string('name');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        $this->fill();
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }

    /**
     * Insert the ISO 3166 countries that are missing; existing rows are left
     * untouched so admin edits survive a re-run.
     */
    public function fill(): void
    {
        $now = now();

        $rows = array_map(static fn (array $country): array => [
            'code'       => strtolower($country['alpha2']),
            'name'       => $country['name'],
            'enabled'    => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], new ISO3166()->all());

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('countries')->insertOrIgnore($chunk);
        }
    }
};
