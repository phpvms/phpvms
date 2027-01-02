<?php

declare(strict_types=1);

use App\Filament\Resources\Airports\Pages\ListAirports;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Filament\Resources\Ranks\Pages\ListRanks;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('remembers the rows per page between visits', function (string $page): void {
    Livewire::test($page)->set('tableRecordsPerPage', 50);

    Livewire::test($page)->assertSet('tableRecordsPerPage', 50);
})->with([
    'airports' => ListAirports::class,
    'pireps'   => ListPireps::class,
]);

it('remembers the rows per page of each table on its own', function (): void {
    $default = Livewire::test(ListRanks::class)->get('tableRecordsPerPage');

    Livewire::test(ListAirports::class)->set('tableRecordsPerPage', 50);

    expect($default)->not->toBe(50);
    Livewire::test(ListRanks::class)->assertSet('tableRecordsPerPage', $default);
});
