<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;
use App\Models\Pirep;

/**
 * Render hook for cards on the PIREP page (airside theme only). `$placement` is
 * `row` (full width of the main column, between the flown route and the
 * timeline) or `side` (side column, under the flight report).
 */
final class SlotPirepCards extends RenderHook
{
    public const string ROW = 'row';

    public const string SIDE = 'side';

    public function __construct(
        public readonly string $placement,
        public readonly Pirep $pirep,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'pireps.detail.cards';
    }
}
