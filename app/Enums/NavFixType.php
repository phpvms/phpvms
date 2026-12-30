<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasSelect;
use Filament\Support\Contracts\HasLabel;

/** The fix types of a planned route. `ltlg` is a bare position: TOC, TOD. */
enum NavFixType: string implements HasLabel
{
    use HasSelect;

    case APT = 'apt';
    case VOR = 'vor';
    case NDB = 'ndb';
    case WPT = 'wpt';
    case LTLG = 'ltlg';

    public function getLabel(): string
    {
        return match ($this) {
            self::APT  => __('common.airport'),
            self::VOR  => 'VOR',
            self::NDB  => __('map.navaid_type.ndb'),
            self::WPT  => __('map.fix_type.waypoint'),
            self::LTLG => __('map.fix_type.position'),
        };
    }
}
