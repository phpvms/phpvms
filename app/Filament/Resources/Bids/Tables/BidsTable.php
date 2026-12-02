<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bids\Tables;

use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Bids\Actions\ReassignBidAircraft;
use App\Features\Bids\Actions\RemoveBid;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Models\Aircraft;
use App\Models\Bid;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Table configuration for the Bids page.
 */
class BidsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label(trans_choice('common.pilot', 1))
                    ->description(fn (Bid $record): ?string => $record->user?->ident)
                    ->searchable(['users.name', 'users.pilot_id']),

                TextColumn::make('flight.flight_number')
                    ->label(trans_choice('common.flight', 1))
                    ->state(fn (Bid $record): ?string => $record->flight?->ident)
                    ->fontFamily(FontFamily::Mono)
                    ->searchable(['flights.flight_number']),

                TextColumn::make('aircraft.registration')
                    ->label(__('common.aircraft'))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder(__('bids.not_chosen')),

                TextColumn::make('userTour.name')
                    ->label(__('bids.tour')),

                TextColumn::make('created_at')
                    ->label(__('bids.placed_at'))
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label(__('bids.expires_at'))
                    ->state(fn (Bid $record): ?Carbon => self::expiresAt($record))
                    ->dateTime()
                    ->placeholder(__('common.never')),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label(trans_choice('common.pilot', 1))
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('has_aircraft')
                    ->label(__('bids.has_aircraft'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('aircraft_id'),
                        false: fn (Builder $query): Builder => $query->whereNull('aircraft_id'),
                    ),
            ])
            ->recordActions([
                Action::make('reassignAircraft')
                    ->label(__('bids.reassign_aircraft'))
                    ->icon(Phosphor::AirplaneTiltLight)
                    ->schema([
                        Select::make('aircraft_id')
                            ->label(__('common.aircraft'))
                            ->options(fn (Bid $record): array => self::eligibleAircraftOptions($record))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Bid $record, array $data): void {
                        $aircraft = Aircraft::query()->findOrFail($data['aircraft_id']);

                        try {
                            app(ReassignBidAircraft::class)->handle($record, $aircraft);
                        } catch (AircraftAlreadyHeld $aircraftAlreadyHeld) {
                            Notification::make()
                                ->title(__('bids.aircraft_not_available'))
                                ->body($aircraftAlreadyHeld->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()->title(__('bids.aircraft_reassigned'))->success()->send();
                    }),

                Action::make('remove')
                    ->label(__('bids.remove'))
                    ->icon(Phosphor::TrashLight)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Bid $record): string => $record->user_tour_id === null
                        ? __('bids.remove_description')
                        : __('bids.remove_tour_description'))
                    ->action(function (Bid $record): void {
                        app(RemoveBid::class)->handle($record->user, $record->flight_id);

                        Notification::make()->title(__('bids.removed'))->success()->send();
                    }),
            ]);
    }

    /**
     * When the bid is swept up by `bids.expire_time` (hours), or null if bids never expire.
     */
    private static function expiresAt(Bid $bid): ?Carbon
    {
        $hours = max(0, (int) setting('bids.expire_time', 0));

        if ($hours === 0 || $bid->created_at === null) {
            return null;
        }

        return $bid->created_at->copy()->addHours($hours);
    }

    /**
     * @return array<int, string> aircraft id => "registration · icao"
     */
    private static function eligibleAircraftOptions(Bid $bid): array
    {
        if ($bid->flight === null || $bid->user === null) {
            return [];
        }

        return app(EligibleAircraft::class)->for($bid->flight, $bid->user)
            ->get()
            ->mapWithKeys(fn (Aircraft $aircraft): array => [$aircraft->id => $aircraft->registration.' · '.$aircraft->icao])
            ->all();
    }
}
