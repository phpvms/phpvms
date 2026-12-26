<?php

declare(strict_types=1);

namespace App\Contracts;

use Illuminate\View\View;

abstract class Composer
{
    /**
     * @return void
     */
    abstract public function compose(View $view); // @pest-ignore-type
}
