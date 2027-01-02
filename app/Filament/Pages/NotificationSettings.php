<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Settings\NotificationsSettings;
use App\Support\Settings\SettingDefinition;
use App\Support\Settings\SettingsRegistry;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Illuminate\Support\Collection;
use Override;

/**
 * Config → Notifications: where Discord messages go, their colours, and which
 * events send Discord messages and mails. Works like the core Settings page,
 * with its own permissions.
 */
class NotificationSettings extends Settings
{
    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::BellLight;

    #[Override]
    protected function settingDefinitions(): Collection
    {
        return app(SettingsRegistry::class)->all()
            ->filter(fn (SettingDefinition $definition): bool => $definition->class === NotificationsSettings::class && !$definition->hidden)
            ->values();
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return __('filament.settings_sections.notifications');
    }

    #[Override]
    public function getTitle(): string
    {
        return __('filament.settings_sections.notifications');
    }
}
