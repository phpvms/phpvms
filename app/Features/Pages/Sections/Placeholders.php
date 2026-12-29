<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use App\Support\Branding;

/**
 * Placeholders in page text, replaced each time it is shown. The stored text keeps them.
 */
final class Placeholders
{
    public static function fill(string $html): string
    {
        return preg_replace_callback(
            '/\{\{\s*(airline_name|site_url|admin_email)\s*\}\}/',
            fn (array $match): string => e(match ($match[1]) {
                'airline_name' => app(Branding::class)->name(),
                'site_url'     => url('/'),
                'admin_email'  => (string) setting('general.admin_email'),
            }),
            $html,
        );
    }
}
