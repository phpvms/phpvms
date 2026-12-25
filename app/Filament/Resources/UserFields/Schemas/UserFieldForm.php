<?php

namespace App\Filament\Resources\UserFields\Schemas;

use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserFieldForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->rule('max:200')
                    ->label(__('common.name'))
                    ->string()
                    ->required(),

                TextInput::make('description')
                    ->label(__('common.description'))
                    ->string(),

                Toggle::make('required')
                    ->label(__('common.required'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->offIcon(Phosphor::XLight)
                    ->offColor('danger')
                    ->onIcon(Phosphor::CheckLight)
                    ->onColor('success'),

                Toggle::make('show_on_registration')
                    ->label(__('filament.user_field_show_on_registration'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->offIcon(Phosphor::XLight)
                    ->offColor('danger')
                    ->onIcon(Phosphor::CheckLight)
                    ->onColor('success'),

                Toggle::make('private')
                    ->label(__('filament.user_field_private'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->offIcon(Phosphor::XLight)
                    ->offColor('danger')
                    ->onIcon(Phosphor::CheckLight)
                    ->onColor('success'),

                Toggle::make('active')
                    ->label(__('common.active'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->offIcon(Phosphor::XLight)
                    ->offColor('danger')
                    ->onIcon(Phosphor::CheckLight)
                    ->onColor('success'),
            ]);
    }
}
