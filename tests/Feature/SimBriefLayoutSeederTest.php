<?php

declare(strict_types=1);

use App\Models\SimBriefAirframe;
use App\Models\SimBriefLayout;
use Database\Seeders\BaseDataSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

test('a fresh install receives the bundled simbrief layouts', function (): void {
    $this->seed(BaseDataSeeder::class);

    $this->assertDatabaseHas('simbrief_layouts', ['id' => 'lido']);
});

test('existing simbrief layouts are left untouched', function (): void {
    SimBriefLayout::query()->create(['id' => 'cust', 'name' => 'CUST', 'name_long' => 'Custom']);

    $this->seed(BaseDataSeeder::class);

    expect(SimBriefLayout::query()->pluck('id')->all())->toBe(['cust']);
});

test('the data migration gives an existing site the simbrief data', function (): void {
    (require database_path('migrations_data/2024_11_16_122416_fetch_initial_simbrief_data.php'))->up();

    expect(SimBriefAirframe::query()->count())->toBeGreaterThan(0);
    expect(SimBriefLayout::query()->count())->toBeGreaterThan(0);
});
