<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Enums\ExpenseType;
use App\Enums\ExpenseUnit;
use App\Enums\FlightType;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()->schema([
                    Select::make('airline_id')
                        ->relationship('airline', 'name')
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->label(__('common.airline')),

                    Select::make('type')
                        ->options(ExpenseType::class)
                        ->searchable()
                        ->native(false)
                        ->required()
                        ->live()
                        ->label(__('common.type')),

                    Select::make('flight_type')
                        ->options(FlightType::class)
                        ->searchable()
                        ->native(false)
                        ->multiple()
                        ->label(__('flights.flighttype')),
                ])
                    ->columnSpanFull()
                    ->columns(3),

                Grid::make()->schema([
                    TextInput::make('name')
                        ->rule('max:255')
                        ->required()
                        ->string()
                        ->label(__('common.name')),

                    TextInput::make('amount')
                        ->numeric()
                        ->step(0.01)
                        ->minValue(0)
                        ->maxValue(9999999999.99)
                        ->required()
                        ->label(__('common.amount')),

                    self::chargedPerSelect(),

                    Toggle::make('multiplier')
                        ->label(__('common.multiplier'))
                        ->columnSpanFull()
                        ->inlineLabel()
                        ->inline()
                        ->onColor('success')
                        ->onIcon(Phosphor::CheckLight)
                        ->offColor('danger')
                        ->offIcon(Phosphor::XLight),

                    Toggle::make('active')
                        ->label(__('common.active'))
                        ->columnSpanFull()
                        ->inlineLabel()
                        ->inline()
                        ->onColor('success')
                        ->onIcon(Phosphor::CheckLight)
                        ->offColor('danger')
                        ->offIcon(Phosphor::XLight),
                ])
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }

    /**
     * Only a per-flight expense has a unit. Any other type is saved as flat,
     * so a rate doesn't stay behind when the type changes.
     */
    public static function chargedPerSelect(): Select
    {
        $isFlight = function (Get $get): bool {
            $type = $get('type');

            return ($type instanceof ExpenseType ? $type : ExpenseType::tryFrom((string) $type)) === ExpenseType::FLIGHT;
        };

        return Select::make('charged_per')
            ->label(__('expenses.charged_per'))
            ->options(ExpenseUnit::class)
            ->default(ExpenseUnit::FLIGHT)
            ->native(false)
            ->required()
            ->visible($isFlight)
            ->dehydratedWhenHidden()
            ->dehydrateStateUsing(fn (Get $get, mixed $state): mixed => $isFlight($get) ? $state : ExpenseUnit::FLIGHT);
    }
}
