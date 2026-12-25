<?php

namespace App\Filament\Resources\Typeratings\Schemas;

use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TyperatingForm
{
    public static function configure(Schema $schema): Schema
    {

        return $schema
            ->components([
                Section::make(__('filament.typerating_information'))
                    ->id('typerating-information')
                    ->aside()
                    ->description(__('filament.typerating_information_description'))
                    ->schema([
                        TextInput::make('name')
                            ->rule('max:255')
                            ->unique(ignoreRecord: true)
                            ->label(__('common.name'))
                            ->required(),

                        TextInput::make('type')
                            ->rule('max:255')
                            ->label(__('common.type'))
                            ->required(),

                        TextInput::make('description')
                            ->rule('max:255')
                            ->label(__('common.description')),

                        TextInput::make('image_url')
                            ->rule('max:255')
                            ->label(__('common.image_url')),

                        Toggle::make('active')
                            ->label(__('common.active'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success'),
                    ])
                    ->columnSpanFull()
                    ->columns(),
            ]);
    }
}
