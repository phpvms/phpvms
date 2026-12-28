<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResponseHeaders implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Guests' public pages (live map and so on) stay embeddable on an airline's own website.
        $framable = !Auth::guard('web')->hasUser() && !$request->is(
            'admin', 'admin/*', 'system', 'system/*', 'login', 'register', 'password/*', 'oauth/*', 'two-factor-challenge', 'user/*',
        );

        if (!$framable && !$response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        return $response;
    }
}
