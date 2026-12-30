<?php

declare(strict_types=1);

namespace App\Enums;

/** The fix types of a planned route. `ltlg` is a bare position: TOC, TOD. */
enum NavFixType: string
{
    case APT = 'apt';
    case VOR = 'vor';
    case NDB = 'ndb';
    case WPT = 'wpt';
    case LTLG = 'ltlg';
}
