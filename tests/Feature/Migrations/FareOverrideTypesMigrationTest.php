<?php

declare(strict_types=1);

use App\Models\Fare;
use App\Models\Flight;
use App\Models\Subfleet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    $this->migration = require database_path('migrations/2027_01_02_000000_split_fare_override_types.php');
    $this->migration->down();

    $this->flight = Flight::factory()->create();
    $this->addRow = function (array $values): int {
        $fareId = Fare::factory()->create()->id;
        DB::table('flight_fare')->insert(['flight_id' => $this->flight->id, 'fare_id' => $fareId, ...$values]);

        return $fareId;
    };
});

it('splits the text into a number and a type', function (?string $text, ?float $value, string $type): void {
    $fareId = ($this->addRow)(['price' => $text, 'cost' => $text, 'capacity' => $text]);

    $this->migration->up();

    $row = DB::table('flight_fare')->where('fare_id', $fareId)->first();
    foreach (['price', 'cost', 'capacity'] as $field) {
        expect($row->{$field} === null ? null : (float) $row->{$field})->toBe($value)
            ->and($row->{$field.'_type'})->toBe($type);
    }
})->with([
    'amount'       => ['50', 50.0, 'amount'],
    'zero'         => ['0', 0.0, 'amount'],
    'percentage'   => ['50%', 50.0, 'percent'],
    'increase'     => ['+10%', 110.0, 'percent'],
    'decrease'     => ['-5%', 95.0, 'percent'],
    'blank'        => ['', null, 'amount'],
    'null'         => [null, null, 'amount'],
    'not a number' => ['cheap', null, 'amount'],
    'negative'     => ['-150%', null, 'amount'],
]);

it('logs the values it cannot keep', function (): void {
    ($this->addRow)(['price' => 'cheap', 'cost' => '']);
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, '"cheap"') && str_contains($message, 'flight_fare.price is not a valid number; 1 row(s)'));

    $this->migration->up();
});

it('splits subfleet overrides and leaves the auto price inputs alone', function (): void {
    $subfleet = Subfleet::factory()->create();
    $fare = Fare::factory()->create();
    DB::table('subfleet_fare')->insert(['subfleet_id' => $subfleet->id, 'fare_id' => $fare->id, 'price' => '120%', 'per_nm' => 0.25]);

    $this->migration->up();

    $row = DB::table('subfleet_fare')->where('fare_id', $fare->id)->first();
    expect((float) $row->price)->toBe(120.0)
        ->and($row->price_type)->toBe('percent')
        ->and((float) $row->per_nm)->toBe(0.25);
});

it('finishes a run that was cut short', function (): void {
    $fareId = ($this->addRow)(['price' => '50%', 'cost' => '80%']);

    // Stopped after the price was done and the old cost column was dropped.
    $this->migration->up();
    Schema::table('flight_fare', fn (Blueprint $table) => $table->renameColumn('cost', 'cost_new'));

    $this->migration->up();

    $row = DB::table('flight_fare')->where('fare_id', $fareId)->first();
    expect((float) $row->price)->toBe(50.0)
        ->and($row->price_type)->toBe('percent')
        ->and((float) $row->cost)->toBe(80.0)
        ->and($row->cost_type)->toBe('percent');
});

it('finishes a run that stopped while converting, and leaves no index behind', function (): void {
    $fareId = ($this->addRow)(['price' => '50%']);
    Schema::table('flight_fare', function (Blueprint $table): void {
        $table->string('price_type', 10)->default('amount');
        $table->decimal('price_new', 12, 4)->nullable();
        $table->index('price', 'flight_fare_price_split');
    });

    $this->migration->up();

    $row = DB::table('flight_fare')->where('fare_id', $fareId)->first();
    expect((float) $row->price)->toBe(50.0)
        ->and($row->price_type)->toBe('percent')
        ->and(Schema::hasIndex('flight_fare', 'flight_fare_price_split'))->toBeFalse();
});

it('rolls back to text', function (): void {
    $fareId = ($this->addRow)(['price' => '+10%', 'cost' => '12.50', 'capacity' => null]);

    $this->migration->up();
    $this->migration->down();

    $row = DB::table('flight_fare')->where('fare_id', $fareId)->first();
    expect($row->price)->toBe('110%')
        ->and($row->cost)->toBe('12.5')
        ->and($row->capacity)->toBeNull()
        ->and(Schema::hasColumn('flight_fare', 'price_type'))->toBeFalse();

    $this->migration->up();
});
