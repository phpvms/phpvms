<?php

declare(strict_types=1);

namespace App\Settings;

use Override;
use Spatie\LaravelSettings\Settings;

/**
 * The activity feed.
 *
 * Labels and descriptions: `resources/lang/en/settings.php` under `activity_feed`.
 */
final class ActivityFeedSettings extends Settings
{
    public bool $remove_cancelled_pirep_entries = true;

    public bool $public_permalinks = false;

    public bool $guests_can_read_comments = false;

    public int $inbox_prune_days = 30;

    #[Override]
    public static function group(): string
    {
        return 'activity_feed';
    }
}
