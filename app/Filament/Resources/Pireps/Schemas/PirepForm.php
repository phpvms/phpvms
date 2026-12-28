<?php

namespace App\Filament\Resources\Pireps\Schemas;

use App\Enums\FlightType;
use App\Filament\Forms\Components\AirportSelect;
use App\Models\Pirep;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PirepForm
{
    public static function configure(Schema $schema): Schema
    {

        return $schema
            ->components([
                Section::make(__('filament.basic_information'))->schema([

                    TextInput::make('flight_number')
                        ->integer()
                        ->maxLength(4)
                        ->label(__('flights.flightnumber')),

                    TextInput::make('route_code')
                        ->rule('max:5')
                        ->label(__('flights.routecode')),

                    TextInput::make('route_leg')
                        ->rule('max:5')
                        ->label(__('flights.routeleg')),

                    Select::make('flight_type')
                        ->label(__('flights.flighttype'))
                        ->disabled(false)
                        ->options(FlightType::class)
                        ->native(false),

                    TextEntry::make('source')
                        ->label(__('pireps.source'))
                        ->state(fn (Pirep $record): string => $record->source->getLabel().(filled($record->source_name) ? '('.$record->source_name.')' : '')),
                ])
                    ->aside()
                    ->description(__('filament.pirep_basic_information_description'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->disabled(fn (Pirep $record): bool => $record->read_only),

                Section::make(__('filament.pirep_details'))
                    ->schema([
                        Select::make('airline_id')
                            ->label(__('common.airline'))
                            ->relationship('airline', 'name')
                            ->native(false)
                            ->disabled(fn (Pirep $record): bool => $record->read_only),

                        Select::make('aircraft_id')
                            ->label(__('common.aircraft'))
                            ->relationship('aircraft', 'name')
                            ->native(false)
                            ->disabled(fn (Pirep $record): bool => $record->read_only),

                        AirportSelect::make('dpt_airport_id')
                            ->label(__('airports.departure'))
                            ->airportRelationship('dpt_airport')
                            ->disabled(fn (Pirep $record): bool => $record->read_only),

                        AirportSelect::make('arr_airport_id')
                            ->label(__('airports.arrival'))
                            ->airportRelationship('arr_airport')
                            ->disabled(fn (Pirep $record): bool => $record->read_only),

                        TimePicker::make('flight_time')
                            ->label(__('pireps.flight_time'))
                            ->seconds(false)
                            ->native(false),

                        TextInput::make('level')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(2147483647)
                            ->hint(__('common.in_feet'))
                            ->label(__('pireps.flight_level')),

                        TextInput::make('block_fuel')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->numeric()
                            ->label(__('pireps.block_fuel'))
                            ->hint(__('common.in_lbs')),

                        TextInput::make('fuel_used')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->numeric()
                            ->label(__('pireps.fuel_used'))
                            ->hint(__('common.in_lbs')),

                        TextInput::make('distance')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->numeric()
                            ->label(__('common.distance'))
                            ->hint(__('common.in_nautical_miles')),

                        TextInput::make('score')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->label(__('pireps.score')),
                    ])
                    ->aside()
                    ->description(__('filament.pirep_details_description'))
                    ->columnSpanFull()
                    ->columns(2),

                Section::make(__('filament.pirep_route_notes'))
                    ->schema([
                        Textarea::make('route')
                            ->autosize()
                            ->label(__('flights.route')),

                        RichEditor::make('notes')
                            ->label(__('common.notes')),
                    ])
                    ->aside()
                    ->description(__('filament.pirep_route_notes_description'))
                    ->columnSpanFull(),

                Section::make(__('filament.planned_details'))
                    ->schema([
                        TimePicker::make('planned_flight_time')
                            ->label(__('pireps.planned_flight_time'))
                            ->seconds(false)
                            ->native(false),

                        TextInput::make('level')
                            ->hint(__('common.in_feet'))
                            ->label(__('pireps.planned_level')),

                        TextInput::make('planned_distance')
                            ->label(__('pireps.planned_distance'))
                            ->hint(__('common.in_nautical_miles')),

                        TextInput::make('landing_rate')
                            ->label(__('pireps.landing_rate'))
                            ->hint(__('common.in_feet_per_minute')),
                    ])
                    ->aside()
                    ->description(__('filament.planned_details_description'))
                    ->disabled()
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }
}
