<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Middleware;
use Closure;
use Illuminate\Http\Request;

/**
 * For the GET routes that change something: themes link to them, so they can't become POST,
 * but a link on another website must not trigger them.
 */
class RefuseCrossSite implements Middleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->headers->get('Sec-Fetch-Site') === 'cross-site') {
            return redirect('/');
        }

        return $next($request);
    }
}
