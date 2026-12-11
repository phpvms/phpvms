<?php

declare(strict_types=1);

namespace App\Filament\Setup;

use App\Features\Setup\Actions\CompleteSetup;
use App\Models\User;
use App\Support\Countries;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Wizard\Step;
use Throwable;

/**
 * The first-start onboarding steps and their save, shared by the setup page
 * and the dashboard modal so both collect and store the same airline data.
 */
final class OnboardingWizard
{
    /** @return list<Step> */
    public static function steps(): array
    {
        return [
            Step::make(__('installer.setup_wizard.steps.welcome'))
                ->icon(Phosphor::HandWavingLight)
                ->schema([
                    Text::make(__('installer.setup_wizard.welcome_text')),
                ]),

            Step::make(__('installer.setup_wizard.steps.airline'))
                ->icon(Phosphor::AirplaneLight)
                ->columns()
                ->schema([
                    TextInput::make('airline_icao')
                        ->label('ICAO')
                        ->maxLength(8)
                        ->string()
                        ->required()
                        ->unique('airlines', 'icao'),

                    TextInput::make('airline_name')
                        ->label(__('common.name'))
                        ->string()
                        ->required(),
                ]),

            Step::make(__('installer.setup_wizard.steps.country'))
                ->icon(Phosphor::GlobeHemisphereWestLight)
                ->schema([
                    Select::make('airline_country')
                        ->label(__('common.country'))
                        ->options(Countries::getSelectList())
                        ->native(false)
                        ->required()
                        ->searchable(),
                ]),
        ];
    }

    /**
     * Saves the wizard state through {@see CompleteSetup}. False when the save
     * failed; the admin has already been notified.
     *
     * @param array<string, mixed> $state
     */
    public static function complete(array $state): bool
    {
        $user = Filament::auth()->user();

        if (!$user instanceof User) {
            return false;
        }

        try {
            app(CompleteSetup::class)->handle($user, [
                'icao'    => $state['airline_icao'],
                'name'    => $state['airline_name'],
                'country' => $state['airline_country'],
            ]);
        } catch (Throwable $throwable) {
            report($throwable);

            Notification::make()
                ->title(__('installer.setup_wizard.failed'))
                ->body($throwable->getMessage())
                ->danger()
                ->send();

            return false;
        }

        // A null result means another tab already completed setup; either way it is done.
        return true;
    }
}
