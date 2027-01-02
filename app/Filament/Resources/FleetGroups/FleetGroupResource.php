<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups;

use App\Enums\NavigationGroup;
use App\Filament\Resources\FleetGroups\Pages\CreateFleetGroup;
use App\Filament\Resources\FleetGroups\Pages\EditFleetGroup;
use App\Filament\Resources\FleetGroups\Pages\ListFleetGroups;
use App\Filament\Resources\FleetGroups\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\BundlesRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\FlightsRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\SubfleetsRelationManager;
use App\Filament\Resources\FleetGroups\Schemas\FleetGroupForm;
use App\Filament\Resources\FleetGroups\Tables\FleetGroupsTable;
use App\Models\FleetGroup;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;
use UnitEnum;

class FleetGroupResource extends Resource
{
    protected static ?string $model = FleetGroup::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Fleet;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::FoldersLight;

    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return FleetGroupForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return FleetGroupsTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            SubfleetsRelationManager::class,
            AircraftRelationManager::class,
            FlightsRelationManager::class,
            BundlesRelationManager::class,
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index'  => ListFleetGroups::route('/'),
            'create' => CreateFleetGroup::route('/create'),
            'edit'   => EditFleetGroup::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return __('filament.fleet_groups.label');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('filament.fleet_groups.plural_label');
    }
}
