<?php

declare(strict_types=1);

namespace App\Filament\Resources\Countries\Tables;

use App\Models\Country;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class CountriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('flag')
                    ->label('')
                    ->state(fn (Country $record): string => asset('/assets/global/flags/4x3/'.$record->code.'.svg'))
                    ->width(32)
                    ->height(24),

                TextColumn::make('code')
                    ->label(__('common.code'))
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->searchable(),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                // Self-saving, so the write is gated here: `disabled()` only
                // hides the affordance, `updateStateUsing` is the real check.
                ToggleColumn::make('enabled')
                    ->label(__('common.enabled'))
                    ->disabled(fn (): bool => !Gate::allows('update', Country::class))
                    ->updateStateUsing(function (Country $record, mixed $state): void {
                        abort_unless(Gate::allows('update', Country::class), 403);

                        $record->update(['enabled' => (bool) $state]);
                    }),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('enabled')
                    ->label(__('common.enabled')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkToggle('enable', __('common.enable'), true),
                    self::bulkToggle('disable', __('common.disable'), false),
                ]),
            ]);
    }

    /**
     * Updates through the models, not a mass query: the cache flush hangs off
     * the model `saved` event.
     */
    private static function bulkToggle(string $name, string $label, bool $enabled): BulkAction
    {
        return BulkAction::make($name)
            ->label($label)
            ->authorize('update', Country::class)
            ->action(function (Collection $records) use ($enabled): void {
                $records->each->update(['enabled' => $enabled]);
            })
            ->deselectRecordsAfterCompletion();
    }
}
