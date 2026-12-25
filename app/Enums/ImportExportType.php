<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasSelect;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Subfleet;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;

enum ImportExportType: int implements HasLabel
{
    use HasSelect;

    case AIRLINE = 1;
    case AIRCRAFT = 2;
    case AIRPORT = 3;
    case EXPENSES = 4;
    case FARES = 5;
    case FLIGHTS = 6;
    case SUBFLEETS = 7;

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::AIRLINE   => Airline::class,
            self::AIRCRAFT  => Aircraft::class,
            self::AIRPORT   => Airport::class,
            self::EXPENSES  => Expense::class,
            self::FARES     => Fare::class,
            self::FLIGHTS   => Flight::class,
            self::SUBFLEETS => Subfleet::class,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::AIRLINE   => 'airline',
            self::AIRCRAFT  => 'aircraft',
            self::AIRPORT   => 'airport',
            self::EXPENSES  => 'expense',
            self::FARES     => 'fare',
            self::FLIGHTS   => 'flight',
            self::SUBFLEETS => 'subfleet',
        };
    }
}
