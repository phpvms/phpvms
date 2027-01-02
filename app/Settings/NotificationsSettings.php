<?php

declare(strict_types=1);

namespace App\Settings;

use App\Support\Settings\SettingField;
use Override;
use Spatie\LaravelSettings\Settings;

/**
 * Which events send mails and Discord messages, and where.
 *
 * Labels and descriptions: `resources/lang/en/settings.php` under `notifications`.
 */
final class NotificationsSettings extends Settings
{
    #[SettingField(section: 'discord')]
    public string $discord_public_route = '';

    #[SettingField(section: 'discord')]
    public string $discord_private_route = '';

    #[SettingField(section: 'discord')]
    public string $discord_color_success = '#0B6623';

    #[SettingField(section: 'discord')]
    public string $discord_color_warning = '#FD6A02';

    #[SettingField(section: 'discord')]
    public string $discord_color_error = '#ED2939';

    #[SettingField(section: 'discord')]
    public bool $discord_pirep_status = true;

    #[SettingField(section: 'mail')]
    public bool $mail_pirep_admin = true;

    #[SettingField(section: 'mail')]
    public bool $mail_pirep_user_ack = true;

    #[SettingField(section: 'mail')]
    public bool $mail_pirep_user_rej = true;

    #[SettingField(section: 'mail')]
    public bool $mail_news = true;

    #[SettingField(section: 'discord')]
    public bool $discord_award_awarded = true;

    #[SettingField(section: 'discord')]
    public bool $discord_user_rank_changed = true;

    #[SettingField(section: 'discord')]
    public bool $discord_pirep_diverted = true;

    #[SettingField(section: 'discord')]
    public bool $discord_pirep_filed = true;

    #[SettingField(section: 'discord')]
    public bool $discord_tour_completed = true;

    #[SettingField(section: 'discord')]
    public bool $discord_news = true;

    #[SettingField(section: 'discord')]
    public bool $discord_user_registered = true;

    #[SettingField(section: 'discord')]
    public bool $discord_monthly_finances = false;

    #[Override]
    public static function group(): string
    {
        return 'notifications';
    }
}
