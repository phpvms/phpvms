<?php

namespace App\Filament\Resources\Pireps\RelationManagers;

use App\Filament\RelationManagers\AuthorizesThroughOwner;
use App\Models\Pirep;
use App\Models\PirepField;
use App\Models\PirepFieldValue;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Override;

class FieldValuesRelationManager extends RelationManager
{
    use AuthorizesThroughOwner;

    protected static string $relationship = 'field_values';

    #[Override]
    public function form(Schema $schema): Schema
    {
        /** @var Pirep $pirep */
        $pirep = $this->getOwnerRecord();
        $pirepFieldValues = PirepFieldValue::where('pirep_id', $pirep->id)->pluck('name');

        $pirepFields = PirepField::whereNotIn('name', $pirepFieldValues)->pluck('name', 'name')->toArray();

        return $schema
            ->components([
                Select::make('name')
                    ->label(__('common.name'))
                    ->required()
                    ->options($pirepFields),

                TextInput::make('value')
                    ->rule('max:255')
                    ->label(trans_choice('common.value', 1))
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('pirep'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name')),

                TextInputColumn::make('value')
                    ->rules(['required', 'max:255'])
                    ->label(trans_choice('common.value', 1))
                    ->disabled(fn (PirepFieldValue $record): bool => $record->pirep->read_only || !Gate::allows('update', $record->pirep)),

                TextColumn::make('source')
                    ->label(__('pireps.source'))
                    ->badge(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->hidden(function (): bool {
                        /** @var Pirep $pirep */
                        $pirep = $this->getOwnerRecord();

                        return $pirep->read_only;
                    })
                    ->mutateDataUsing(function (array $data): array {
                        /** @var Pirep $pirep */
                        $pirep = $this->getOwnerRecord();

                        $data['pirep_id'] = $pirep->id;
                        $data['slug'] = Str::slug($data['name']);

                        return $data;
                    }),
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice( 'pireps.field_value', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('pireps.field_value', 2);
    }
}
