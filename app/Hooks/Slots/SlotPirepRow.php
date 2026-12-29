<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;
use App\Http\Data\PirepListItemData;

/**
 * Render hook for one logbook row (airside theme only). `$placement` is
 * `badges` (next to the flight number, inside the row link: no links or
 * buttons there) or `line` (a full-width line below the row, outside the link).
 */
final class SlotPirepRow extends RenderHook
{
    public const string BADGES = 'badges';

    public const string LINE = 'line';

    public function __construct(
        public readonly string $placement,
        public readonly PirepListItemData $pirep,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'pireps.row';
    }
}
