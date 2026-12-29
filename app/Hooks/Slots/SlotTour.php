<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;
use App\Http\Data\TourListItemData;

/**
 * Render hook for one tour (airside theme only). `$placement` is
 * `card.actions` (among the buttons of a tour card), `card.body` (end of the
 * card body) or `row` (tour page, between the image and the legs).
 */
final class SlotTour extends RenderHook
{
    public const string CARD_ACTIONS = 'card.actions';

    public const string CARD_BODY = 'card.body';

    public const string ROW = 'row';

    public function __construct(
        public readonly string $placement,
        public readonly TourListItemData $tour,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'tours.tour';
    }
}
