<?php

declare(strict_types=1);

namespace App\Contracts;

use Closure;
use Illuminate\Http\Request;

interface Middleware
{
    /**
     * @return mixed
     */
    public function handle(Request $request, Closure $next); // @pest-ignore-type
}
