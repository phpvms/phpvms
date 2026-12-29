<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;

/**
 * Render hook every page of the airside theme carries (airside theme only).
 *
 * `$placement` is where the fill draws:
 *
 * - `top`: first in the page.
 * - `bottom`: last in the page.
 * - `header`: the button row next to the page title.
 *
 * `$page` says which page it is, such as `flight-show` or `news`. `$record` is
 * what the page is about (a model or a DTO), null on a list page.
 */
final class SlotPage extends RenderHook
{
    public const string TOP = 'top';

    public const string BOTTOM = 'bottom';

    public const string HEADER = 'header';

    public function __construct(
        public readonly string $placement,
        public readonly string $page,
        public readonly ?object $record = null,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'page.content';
    }
}
