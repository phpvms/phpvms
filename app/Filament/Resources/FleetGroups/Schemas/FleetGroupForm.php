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
     * Compared in PHP, because the databases disagree on case: SQLite's lower()
     * only knows unaccented letters.
     */
    private static function nameIsFree(?FleetGroup $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $normalize = fn (mixed $name): string => Str::lower(Str::trim((string) $name));

            $taken = FleetGroup::query()
                ->whereKeyNot($record?->getKey())
                ->pluck('name')
                ->map($normalize)
                ->contains($normalize($value));

            if ($taken) {
                $fail(__('validation.unique', ['attribute' => Str::lower(__('common.name'))]));
            }
        };
    }
}
