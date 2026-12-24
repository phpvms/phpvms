<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bids\Tables;

use App\Events\BidRemovedByAdmin;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Bids\Actions\ReassignBidAircraft;
use App\Features\Bids\Queries\EligibleAircraft;
use App\Features\Tour\Enums\TourStatus;
use App\Features\Tour\Models\UserTour;
use App\Features\Tour\TourService;
use App\Models\Aircraft;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\User;
use App\Services\BidService;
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
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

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
                    ->searchable(),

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
                    ->authorize('update')
                    ->visible(fn (Bid $record): bool => $record->flight instanceof Flight && !$record->flight->trashed())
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
                            self::notifyAircraftNotAvailable(self::heldByMessage($aircraft, $aircraftAlreadyHeld));

                            return;
                        } catch (ValidationException $validationException) {
                            self::notifyAircraftNotAvailable((string) collect($validationException->errors())->flatten()->first());

                            return;
                        }

                        Notification::make()->title(__('bids.aircraft_reassigned'))->success()->send();
                    }),

                Action::make('remove')
                    ->label(__('bids.remove'))
                    ->icon(Phosphor::TrashLight)
                    ->color('danger')
                    ->authorize('delete')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Bid $record): string => $record->user_tour_id === null
                        ? __('bids.remove_description')
                        : __('bids.remove_tour_description'))
                    ->action(function (Bid $record): void {
                        self::removeBid($record);

                        Notification::make()->title(__('bids.removed'))->success()->send();
                    }),
            ]);
    }

    private static function notifyAircraftNotAvailable(string $message): void
    {
        Notification::make()
            ->title(__('bids.aircraft_not_available'))
            ->body($message)
            ->danger()
            ->send();
    }

    /**
     * Name whoever holds the aircraft now: the exception thrown for a bid
     * check says "a bid" whatever the holder really is.
     */
    private static function heldByMessage(Aircraft $aircraft, AircraftAlreadyHeld $exception): string
    {
        $holder = $aircraft->refresh()->holdLabel();

        return $holder === null
            ? $exception->getMessage()
            : __('bids.aircraft_held_by', ['holder' => $holder]);
    }

    /**
     * Remove a bid whatever state its flight is in. The pilot path
     * (`RemoveBid`) only finds visible flights, but an admin most needs to clear
     * bids on flights that are hidden, deleted or from an inactive airline.
     */
    private static function removeBid(Bid $bid): void
    {
        $tour = $bid->userTour;

        if ($tour instanceof UserTour && $tour->status === TourStatus::InProgress) {
            app(TourService::class)->cancel($tour);

            if ($bid->user instanceof User) {
                event(new BidRemovedByAdmin($bid->user, tour: $tour->name));
            }

            return;
        }

        $flight = Flight::withTrashed()->find($bid->flight_id);
        $bids = app(BidService::class);

        if ($flight instanceof Flight && !$flight->trashed() && $bid->user instanceof User) {
            $bids->removeBid($flight, $bid->user);
        } else {
            $bids->forgetBids(new EloquentCollection([$bid]));

            if ($flight instanceof Flight) {
                $bids->recomputeFlightBidState($flight);
            }
        }

        if ($bid->user instanceof User) {
            event(new BidRemovedByAdmin(
                $bid->user,
                flightId: $flight?->id,
                ident: $flight?->ident,
                route: $flight instanceof Flight ? $flight->dpt_airport_id.' - '.$flight->arr_airport_id : null,
            ));
        }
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
