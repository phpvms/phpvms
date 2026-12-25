<?php

namespace App\Filament\Resources\FlightBundles\Resources\Flight\RelationManagers;

use App\Filament\RelationManagers\AuthorizesThroughOwner;
use App\Models\Flight;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;

class FieldValuesRelationManager extends RelationManager
{
    use AuthorizesThroughOwner;

    protected static string $relationship = 'field_values';

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('common.name'))
                    ->required()
                    ->string()
                    ->maxLength(255),

                TextInput::make('value')
                    ->label(trans_choice('common.value', 1))
                    ->required()
                    ->string()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name')),

                TextInputColumn::make('value')
                    ->label(trans_choice('common.value', 1)),
            ])
            ->filters([
                //
            ])
            ->emptyStateIcon(Phosphor::ColumnsLight)
            ->emptyStateHeading(__('filament.flights.fields_empty_heading'))
            ->emptyStateDescription(__('filament.flights.fields_empty_description'))
            ->headerActions([
                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing(function (array $data): array {
                        /** @var Flight $flight */
                        $flight = $this->getOwnerRecord();

                        $data['flight_id'] = $flight->id;
                        $data['slug'] = Str::slug($data['name']);

                        return $data;
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice( 'common.field', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('common.field', 2);
    }
}
