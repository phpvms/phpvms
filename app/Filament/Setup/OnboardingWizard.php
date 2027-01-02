<?php

declare(strict_types=1);

namespace App\Filament\Setup;

use App\Features\Setup\Actions\CompleteSetup;
use App\Filament\Pages\Branding;
use App\Filament\Pages\Settings;
use App\Filament\Pages\Theme;
use App\Filament\Resources\Airports\AirportResource;
use App\Filament\Resources\FlightBundles\FlightBundleResource;
use App\Filament\Resources\Ranks\RankResource;
use App\Filament\Resources\Subfleets\SubfleetResource;
use App\Filament\Support\SettingFieldFactory;
use App\Models\Airline;
use App\Models\User;
use App\Support\Branding as BrandingSupport;
use App\Support\Countries;
use App\Support\Settings\SettingsRegistry;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use LogicException;
use Throwable;

/**
 * The first-start onboarding wizard: its steps, prefill and save. The setting
 * fields are the ones the Settings, Branding and Theme pages use.
 */
final class OnboardingWizard
{
    /** Settings edited through the core Settings page fields, by step. */
    private const array SETTINGS = [
        'site'   => ['general.site_name', 'general.admin_email', 'general.start_date', 'general.telemetry'],
        'units'  => ['units.currency', 'units.distance', 'units.weight', 'units.speed', 'units.altitude', 'units.fuel', 'units.volume', 'units.temperature'],
        'pilots' => ['pilots.auto_accept', 'general.invite_only_registrations', 'general.disable_registrations'],
    ];

    /** Settings with their own fields on the Look step. */
    private const array LOOK_SETTINGS = ['branding.brand_color', 'general.theme'];

    /** @return list<Step> */
    public static function steps(): array
    {
        return [
            Step::make(__('installer.setup_wizard.steps.airline'))
                ->icon(Phosphor::AirplaneLight)
                ->columns()
                ->schema([
                    TextInput::make('airline_icao')
                        ->label('ICAO')
                        ->maxLength(8)
                        ->string()
                        ->required()
                        ->rule(fn (): Unique => Rule::unique('airlines', 'icao')->ignore(self::adminAirline()?->id)),

                    TextInput::make('airline_name')
                        ->rule('max:50')
                        ->label(__('common.name'))
                        ->string()
                        ->required(),

                    Select::make('airline_country')
                        ->label(__('common.country'))
                        ->options(Countries::getSelectList())
                        ->native(false)
                        ->required()
                        ->searchable()
                        ->columnSpanFull(),
                ]),

            Step::make(__('installer.setup_wizard.steps.site'))
                ->icon(Phosphor::GlobeHemisphereWestLight)
                ->schema(self::settingFields('site')),

            Step::make(__('installer.setup_wizard.steps.units'))
                ->icon(Phosphor::RulerLight)
                ->schema(self::settingFields('units')),

            Step::make(__('installer.setup_wizard.steps.pilots'))
                ->icon(Phosphor::UsersLight)
                ->schema(self::settingFields('pilots')),

            Step::make(__('installer.setup_wizard.steps.look'))
                ->icon(Phosphor::PaletteLight)
                ->schema([
                    // The swatches only; the custom colour stays on the Branding page.
                    ...array_filter(Branding::brandColorFields(), fn (Component $field): bool => !$field instanceof ColorPicker),

                    Select::make('general.theme')
                        ->label(__('filament.theme_current'))
                        ->helperText(__('filament.theme_current_hint'))
                        ->options(fn (): array => Theme::themeOptions())
                        ->in(fn (): array => array_keys(Theme::themeOptions()))
                        ->required()
                        ->native(false)
                        ->columnSpanFull(),
                ]),
        ];
    }

    /**
     * The wizard's starting state: the current value of every setting it edits.
     *
     * @return array<string, mixed>
     */
    public static function fill(): array
    {
        $values = [];

        foreach (self::settingKeys() as $key) {
            $values[$key] = SettingFieldFactory::formValue(setting($key));
        }

        $values['branding.brand_color'] = app(BrandingSupport::class)->brandColor();

        $airline = self::adminAirline();

        if ($airline instanceof Airline) {
            $values['airline_icao'] = $airline->icao;
            $values['airline_name'] = $airline->name;
            $values['airline_country'] = $airline->country;
        }

        return Arr::undot($values);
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

        if (!$user instanceof User || !self::canSave()) {
            return false;
        }

        try {
            $airline = app(CompleteSetup::class)->handle($user, [
                'icao'    => $state['airline_icao'],
                'name'    => $state['airline_name'],
                'country' => $state['airline_country'],
            ], Arr::only(Arr::dot($state), self::settingKeys()));
        } catch (Throwable $throwable) {
            report($throwable);

            Notification::make()
                ->title(__('installer.setup_wizard.failed'))
                ->body($throwable->getMessage())
                ->danger()
                ->send();

            return false;
        }

        if (!$airline instanceof Airline) {
            Notification::make()
                ->title(__('installer.setup_wizard.already_done'))
                ->warning()
                ->send();

            return true;
        }

        // Here, not in the wizard: the admin pages they open stay closed until setup is saved.
        Notification::make()
            ->title(__('installer.setup_wizard.saved'))
            ->body(__('installer.setup_wizard.next_text'))
            ->success()
            ->persistent()
            ->actions([
                self::link('hub', AirportResource::getUrl(), Phosphor::MapPinLight),
                self::link('fleet', SubfleetResource::getUrl('create'), Phosphor::AirplaneTiltLight),
                self::link('ranks', RankResource::getUrl('create'), Phosphor::MedalLight),
                self::link('schedules', FlightBundleResource::getUrl('create'), Phosphor::CalendarLight),
            ])
            ->send();

        return true;
    }

    /**
     * The wizard writes site, registration, theme and branding settings, so it
     * needs the edit ability of every page that owns them.
     */
    public static function canSave(): bool
    {
        return Settings::canEdit() && Theme::canEdit() && Branding::canEdit();
    }

    private static function adminAirline(): ?Airline
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user->airline : null;
    }

    /** @return list<string> */
    private static function settingKeys(): array
    {
        return [...array_merge(...array_values(self::SETTINGS)), ...self::LOOK_SETTINGS];
    }

    /** @return list<Field> */
    private static function settingFields(string $step): array
    {
        $registry = app(SettingsRegistry::class);

        return array_map(
            fn (string $key): Field => SettingFieldFactory::make($registry->find($key) ?? throw new LogicException("Unknown setting {$key}")),
            self::SETTINGS[$step],
        );
    }

    private static function link(string $name, string $url, Phosphor $icon): Action
    {
        return Action::make('next-'.$name)
            ->label(__('installer.setup_wizard.next.'.$name))
            ->icon($icon)
            ->url($url)
            ->link();
    }
}
