<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\Schemas;

use App\Models\FleetGroup;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FleetGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.fleet_groups.information'))
                    ->id('fleet-group-information')
                    ->aside()
                    ->description(__('filament.fleet_groups.information_description'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('common.name'))
                            ->required()
                            ->trim()
                            // As the model stores it, for the index check below.
                            ->mutateStateForValidationUsing(fn (?string $state): string => Str::squish((string) $state))
                            ->maxLength(255)
                            // The index's own idea of equal, such as ignoring accents on MySQL.
                            ->unique(ignoreRecord: true)
                            ->rule(fn (?FleetGroup $record): Closure => self::nameIsFree($record)),

                        Textarea::make('description')
                            ->label(__('common.description')),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * The rule loads the names on first use, so share it to check several.
     *
     * @param FleetGroup|null $record the group being renamed, which may keep its name
     */
    public static function nameIsFree(?FleetGroup $record = null): Closure
    {
        $taken = null;

        return function (string $attribute, mixed $value, Closure $fail) use ($record, &$taken): void {
            $taken ??= FleetGroup::query()
                ->whereKeyNot($record?->getKey())
                ->pluck('name')
                ->map(FleetGroup::normalizeName(...));

            if ($taken->contains(FleetGroup::normalizeName((string) $value))) {
                $fail(__('validation.unique', ['attribute' => Str::lower(__('common.name'))]));
            }
        };
    }
}
