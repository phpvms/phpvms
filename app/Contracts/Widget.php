<?php

declare(strict_types=1);

namespace App\Contracts;

use Arrilot\Widgets\AbstractWidget;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

/**
 * Class Widget
 */
abstract class Widget extends AbstractWidget
{
    public $cacheTime = 0;

    /**
     * Render the template
     *
     *
     * @return Factory|View
     */
    public function view(string $template, array $vars = []) // @pest-ignore-type
    {
        return view($template, $vars);
    }
}
