<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bids;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Bids\Pages\ListBids;
use App\Filament\Resources\Bids\Tables\BidsTable;
use App\Models\Bid;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;
use UnitEnum;

class BidResource extends Resource
{
    protected static ?string $model = Bid::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Operations;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::BookmarkSimpleLight;

    #[Override]
    public static function table(Table $table): Table
    {
        return BidsTable::configure($table);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListBids::route('/'),
        ];
    }

    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user.airline', 'flight' => fn (Relation $query) => $query->withTrashed()->with('airline'), 'aircraft', 'userTour']);
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return __('bids.title');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('bids.title');
    }
}
