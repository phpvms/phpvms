<?php

declare(strict_types=1);

namespace App\Filament\Resources\Countries;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Countries\Pages\EditCountry;
use App\Filament\Resources\Countries\Pages\ListCountries;
use App\Filament\Resources\Countries\Schemas\CountryForm;
use App\Filament\Resources\Countries\Tables\CountriesTable;
use App\Models\Country;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;
use UnitEnum;

/**
 * Admin screen over the country list: rename a country or hide it from every
 * dropdown. Countries are seeded from ISO 3166-1, so there is no create or
 * delete.
 */
class CountryResource extends Resource
{
    protected static ?string $model = Country::class;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::GlobeHemisphereWestLight;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Planning;

    protected static ?int $navigationSort = 5;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return CountryForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return CountriesTable::configure($table);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCountries::route('/'),
            'edit'  => EditCountry::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return __('common.country');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('common.countries');
    }
}
