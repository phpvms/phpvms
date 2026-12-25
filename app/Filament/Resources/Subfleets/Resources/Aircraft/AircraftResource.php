<?php

namespace App\Filament\Resources\Subfleets\Resources\Aircraft;

use App\Filament\RelationManagers\ExpensesRelationManager;
use App\Filament\RelationManagers\FilesRelationManager;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\CreateAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Pages\EditAircraft;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas\AircraftForm;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Tables\AircraftTable;
use App\Filament\Resources\Subfleets\SubfleetResource;
use App\Models\Aircraft;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;

class AircraftResource extends Resource
{
    protected static ?string $model = Aircraft::class;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::StackLight;

    protected static ?string $parentResource = SubfleetResource::class;

    protected static ?string $recordTitleAttribute = 'registration';

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return AircraftForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return AircraftTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            ExpensesRelationManager::class,
            FilesRelationManager::class,
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'create' => CreateAircraft::route('/create'),
            'edit'   => EditAircraft::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /** Filament scopes through Subfleet::aircraft(), which would 404 an inactive aircraft. */
    #[Override]
    public static function scopeEloquentQueryToParent(Builder $query, Model $parentRecord): Builder
    {
        return $query->whereBelongsTo($parentRecord, 'subfleet');
    }

    #[Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'registration', 'icao'];
    }

    /**
     * @param Aircraft $record
     */
    #[Override]
    public static function getGlobalSearchResultTitle(Model $record): string|Htmlable
    {
        return $record->name.' - '.$record->registration;
    }

    /**
     * Nested resource: vendor returns null because the parent record is missing
     * from the URL parameters, which would drop every result.
     *
     * @param Aircraft $record
     */
    #[Override]
    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        if (!static::canEdit($record)) {
            return null;
        }

        return static::getUrl('edit', [
            'subfleet' => $record->subfleet_id,
            'record'   => $record,
        ]);
    }
}
