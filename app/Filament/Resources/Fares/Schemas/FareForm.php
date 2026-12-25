<?php

namespace App\Filament\Resources\Fares\Schemas;

use App\Enums\FareType;
use App\Filament\Support\DeletedRecordMessage;
use App\Models\Fare;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FareForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.fare_information'))
                    ->id('fare-information')
                    ->aside()
                    ->description(__('filament.fare_description'))
                    ->schema([
                        TextInput::make('code')
                            ->rule('max:50')
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => fn (mixed $state): ?string => DeletedRecordMessage::for(Fare::class, 'code', $state)])
                            ->label(__('flights.code'))
                            ->required()
                            ->string(),

                        TextInput::make('name')
                            ->rule('max:50')
                            ->label(__('common.name'))
                            ->required()
                            ->string(),
                        Select::make('type')
                            ->label(__('common.type'))
                            ->options(FareType::class)
                            ->required()
                            ->native(false),

                        Textarea::make('notes')
                            ->rule('max:255')
                            ->label(__('common.notes'))
                            ->columnSpanFull(),

                        Toggle::make('active')
                            ->label(__('common.active'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success'),
                    ])
                    ->columnSpanFull()
                    ->columns(columns: 2),

                Section::make(__('filament.fare_pricing'))
                    ->id('fare-pricing')
                    ->aside()
                    ->description(__('filament.fare_pricing_description'))
                    ->schema([
                        TextInput::make('price')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->label(__('common.price'))
                            ->helperText(__('filament.fare_price_hint'))
                            ->numeric(),

                        TextInput::make('base_price')
                            ->maxValue(999999.99)
                            ->label(__('filament.fare_base_price'))
                            ->helperText(__('filament.fare_base_price_hint'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0),

                        TextInput::make('per_nm')
                            ->maxValue(999999.9999)
                            ->label(__('filament.fare_per_nm'))
                            ->helperText(__('filament.fare_per_nm_hint'))
                            ->numeric()
                            ->minValue(0)
                            ->step(0.0001)
                            ->default(0),

                        TextInput::make('multiplier')
                            ->maxValue(9999.9999)
                            ->label(__('filament.fare_multiplier'))
                            ->helperText(__('filament.fare_multiplier_hint'))
                            ->numeric()
                            ->minValue(0)
                            ->step(0.0001)
                            ->default(1),

                        TextInput::make('cost')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->label(__('common.cost'))
                            ->helperText(__('filament.fare_cost_hint'))
                            ->numeric(),

                        TextInput::make('capacity')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(2147483647)
                            ->label(__('common.capacity'))
                            ->helperText(__('filament.fare_capacity_hint'))
                            ->numeric(),
                    ])
                    ->columnSpanFull()
                    ->columns(columns: 3),
            ]);
    }
}
