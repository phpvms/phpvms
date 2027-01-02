<?php

namespace App\Filament\RelationManagers;

use App\Enums\FareOverrideType;
use App\Filament\Actions\Drawer;
use App\Filament\Resources\Fares\Support\FareOverridePreview;
use App\Filament\Support\WriteGuards;
use App\Models\Fare;
use App\Models\FareOverridePivot;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Support\FareOverride;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\HtmlString;
use Override;

class FaresRelationManager extends RelationManager
{
    protected static string $relationship = 'fares';

    /** @var Collection<int, Subfleet>|null loaded once per request */
    private ?Collection $flightSubfleets = null;

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->formatStateUsing(fn (Fare $record): string => $record->name.' ('.$record->code.')'),

                $this->overrideColumn('capacity', __('common.capacity')),
                // The static price is only meaningful when auto pricing is off
                // (auto pricing computes the price), so hide it by default when
                // auto pricing is on — the inverse of the auto-price columns below.
                $this->overrideColumn('price', __('common.price'))
                    ->toggleable(isToggledHiddenByDefault: (bool) setting('fares.auto_price', false)),
                $this->overrideColumn('cost', __('common.cost')),
                // Toggleable and hidden by default unless auto pricing is enabled,
                // to keep the table uncluttered when these values aren't in use.
                $this->autoPriceColumn('base_price'),
                $this->autoPriceColumn('per_nm'),
                $this->autoPriceColumn('multiplier'),
            ])
            ->filters([
                //
            ])
            ->emptyStateIcon(Phosphor::MoneyLight)
            ->emptyStateHeading(__('filament.fare_empty_heading'))
            // A flight with no fares of its own inherits its subfleets'; a
            // subfleet with none simply has none, so only say the former.
            ->emptyStateDescription(fn (): ?string => $this->getOwnerRecord() instanceof Flight
                ? __('filament.fare_empty_description_flight')
                : null)
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                $this->editOverrideAction(),
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice( 'pireps.fare', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('pireps.fare', 2);
    }

    private function overrideColumn(string $field, string $label): TextColumn
    {
        return TextColumn::make('pivot.'.$field)
            ->label($label)
            ->state(function (Fare $record) use ($field): string {
                $override = FareOverride::fromPivot($record->pivot, $field);
                $preview = FareOverridePreview::make($record, $this->subfleets(), $field, $override);

                return $override instanceof FareOverride ? $preview->change() : $preview->inherited();
            })
            ->color(fn (Fare $record): ?string => FareOverride::fromPivot($record->pivot, $field) instanceof FareOverride ? null : 'gray')
            ->description(function (Fare $record) use ($field): ?string {
                $override = FareOverride::fromPivot($record->pivot, $field);

                return match ($override?->type) {
                    null                      => __('common.inherited'),
                    FareOverrideType::Percent => (string) $override,
                    FareOverrideType::Amount  => null,
                };
            });
    }

    private function autoPriceColumn(string $field): TextColumn
    {
        return TextColumn::make('pivot.'.$field)
            ->label(__('filament.fare_'.$field))
            ->placeholder(__('common.inherited'))
            // flight_fare has no auto-price columns.
            ->visible(fn (): bool => !$this->getOwnerRecord() instanceof Flight)
            ->toggleable(isToggledHiddenByDefault: !(bool) setting('fares.auto_price', false));
    }

    private function editOverrideAction(): EditAction
    {
        return Drawer::configure(
            EditAction::make()
                // The row belongs to the flight or subfleet, not to the fare.
                ->authorize(fn (): bool => !$this->isReadOnly() && WriteGuards::mayWrite($this))
                ->modalHeading(fn (Fare $record): string => __('filament.fare_override_heading', ['fare' => $record->name]))
                ->modalDescription(__('filament.fare_override_hint'))
                ->fillForm(fn (Fare $record): array => $this->formData($record->pivot))
                ->using(function (Fare $record, array $data): Fare {
                    $record->pivot->update($data);

                    return $record;
                }),
            [
                $this->overrideField('price', __('common.price')),
                $this->overrideField('cost', __('common.cost')),
                $this->overrideField('capacity', __('common.capacity')),
                $this->autoPriceField('base_price', 999999.99),
                $this->autoPriceField('per_nm', 999999.9999),
                $this->autoPriceField('multiplier', 9999.9999),
            ],
        );
    }

    /** @return array<string, float|string|null> */
    private function formData(Pivot $pivot): array
    {
        $data = $this->getOwnerRecord() instanceof Flight ? [] : $pivot->only(FareOverridePivot::AUTO_PRICE_COLUMNS);

        foreach (FareOverride::FIELDS as $field) {
            $override = FareOverride::fromPivot($pivot, $field);
            $data[$field] = $override?->value;
            $data[$field.'_type'] = ($override->type ?? FareOverrideType::Amount)->value;
        }

        return $data;
    }

    private function overrideField(string $field, string $label): Fieldset
    {
        $unit = $field === 'capacity'
            ? __('filament.fare_override_seats')
            : FareOverrideType::Amount->getLabel();

        return Fieldset::make($label)
            ->columns(1)
            ->schema([
                Flex::make([
                    TextInput::make($field)
                        ->label($label)
                        ->hiddenLabel()
                        ->placeholder(__('common.inherited'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(FareOverride::MAX)
                        ->live(debounce: 300),
                    ToggleButtons::make($field.'_type')
                        ->label(__('filament.fare_override_type'))
                        ->hiddenLabel()
                        ->options([
                            FareOverrideType::Amount->value  => $unit,
                            FareOverrideType::Percent->value => FareOverrideType::Percent->getLabel(),
                        ])
                        ->grouped()
                        ->required()
                        ->live()
                        ->grow(false),
                ]),
                Text::make(fn (Get $get, Fare $record): HtmlString => $this->resultText($record, $field, $get($field), $get($field.'_type'))),
            ]);
    }

    private function autoPriceField(string $field, float $max): TextInput
    {
        return TextInput::make($field)
            ->label(__('filament.fare_'.$field))
            ->placeholder(__('common.inherited'))
            ->visible(fn (): bool => !$this->getOwnerRecord() instanceof Flight)
            ->numeric()
            ->minValue(0)
            ->maxValue($max);
    }

    /** The live line under a field: "50% of the inherited value: $200 → $100". */
    private function resultText(Fare $fare, string $field, mixed $value, mixed $type): HtmlString
    {
        $type = $type instanceof FareOverrideType ? $type : FareOverrideType::tryFrom((string) $type);

        // A number still being typed, or one the save will refuse, has no result yet.
        $isNumber = is_numeric($value) && $value >= 0 && $value <= FareOverride::MAX;
        $override = $isNumber && $type instanceof FareOverrideType ? new FareOverride((float) $value, $type) : null;

        $lines = FareOverridePreview::make($fare, $this->subfleets(), $field, $override)->lines($override instanceof FareOverride);

        $intro = match ($override?->type) {
            null                      => __('common.inherited'),
            FareOverrideType::Percent => __('filament.fare_override_percent_of', ['percent' => (string) $override]),
            FareOverrideType::Amount  => null,
        };

        if (count($lines) === 1) {
            return new HtmlString(e($intro === null ? $lines[0] : $intro.': '.$lines[0]));
        }

        return new HtmlString(implode('<br>', array_map(e(...), $intro === null ? $lines : [$intro.':', ...$lines])));
    }

    /**
     * The subfleets the flight can use, its own or inherited from its bundle or
     * airline, as pricing resolves them. Null on a subfleet.
     *
     * @return Collection<int, Subfleet>|null
     */
    private function subfleets(): ?Collection
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Flight
            ? $this->flightSubfleets ??= $owner->configuredSubfleets(['fares'])
            : null;
    }
}
