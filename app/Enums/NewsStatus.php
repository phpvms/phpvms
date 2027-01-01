<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a news item stands, derived from its publish date (see `News::status()`).
 */
enum NewsStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft     => __('filament.news_status_draft'),
            self::Scheduled => __('filament.news_status_scheduled'),
            self::Published => __('filament.news_status_published'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft     => 'gray',
            self::Scheduled => 'warning',
            self::Published => 'success',
        };
    }
}
