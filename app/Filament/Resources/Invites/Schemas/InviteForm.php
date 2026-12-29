<?php

namespace App\Filament\Resources\Invites\Schemas;

use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class InviteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->rule('max:255')
                    ->label(__('common.email'))
                    ->email()
                    // Same check as registration: an invite for an existing account can never be used.
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : mb_strtolower(trim($state)))
                    ->rule(Rule::unique('users', 'email'))
                    ->live()
                    ->helperText(__('filament.invite_email_hint')),

                DateTimePicker::make('expires_at')
                    ->native(false)
                    ->minDate(now()->addHour())
                    ->label(__('common.expires_at'))
                    ->placeholder(__('common.never')),

                TextInput::make('usage_limit')
                    ->integer()
                    ->maxValue(2147483647)
                    ->label(__('invites.usage_limit'))
                    ->numeric()
                    ->minValue(1)
                    ->disabled(fn (Get $get): bool => $get('email') !== null && $get('email') !== '')
                    ->placeholder(function (Get $get): string {
                        if ($get('email') !== null && $get('email') !== '') {
                            return '1';
                        }

                        return __('invites.no_limit');
                    }),

                Toggle::make('email_link')
                    ->label(__('invites.email_link'))
                    ->belowLabel(__('filament.invite_email_link_hint'))
                    ->columnSpanFull()
                    ->inlineLabel()
                    ->disabled(fn (Get $get): bool => $get('email') === null || $get('email') === '')
                    ->offIcon(Phosphor::XLight)
                    ->offColor('danger')
                    ->onIcon(Phosphor::CheckLight)
                    ->onColor('success'),
            ])
            ->columns();
    }
}
