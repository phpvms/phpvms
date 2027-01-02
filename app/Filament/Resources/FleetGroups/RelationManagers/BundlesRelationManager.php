<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\RelationManagers;

use App\Filament\Resources\FlightBundles\FlightBundleResource;
use App\Models\FlightBundle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;

/** Read-only: a bundle's own page decides which groups it accepts. */
class BundlesRelationManager extends RelationManager
{
    protected static string $relationship = 'bundles';

    public function table(Table $table): Table
    {
        return $table
            // Deleted bundles still keep the group from being deleted.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutGlobalScope(SoftDeletingScope::class))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable(),

                TextColumn::make('deleted_at')
                    ->label(__('common.status'))
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn (): string => __('filament.fleet_groups.deleted')),
            ])
            ->recordUrl(fn (FlightBundle $record): ?string => FlightBundleResource::getGlobalSearchResultUrl($record));
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('filament.bundles.label');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament.bundles.nav_label');
    }
}
