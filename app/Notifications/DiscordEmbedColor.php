<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Settings\NotificationsSettings;

/**
 * Embed colours for the broadcast Discord notifications. Admins change them on
 * the Notifications page; the case values are the defaults.
 *
 * Preserves the palette the notifications carried before they moved onto
 * laravel-discord-notifier. That package's own DiscordColor enum holds
 * Discord's brand colours, which are not these — mapping onto it would have
 * restyled every embed (notably warning, an orange, whose nearest brand colour
 * is a yellow).
 *
 * Deliberately not in App\Enums: that namespace is for Filament-facing domain
 * enums and every member of it must implement HasLabel (see tests/Arch).
 */
enum DiscordEmbedColor: int
{
    case Success = 0x0B6623;

    case Warning = 0xFD6A02;

    case Error = 0xED2939;

    /**
     * The colour the site chose, or the default when the stored value is not a
     * #rrggbb colour (only the admin form validates it).
     */
    public function resolve(): int
    {
        $settings = app(NotificationsSettings::class);

        $color = match ($this) {
            self::Success => $settings->discord_color_success,
            self::Warning => $settings->discord_color_warning,
            self::Error   => $settings->discord_color_error,
        };

        return preg_match('/^#[0-9a-f]{6}$/i', $color) === 1
            ? (int) hexdec(substr($color, 1))
            : $this->value;
    }
}
