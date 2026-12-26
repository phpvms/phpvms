<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For the GET routes that change something: themes link to them, so they can't become POST,
 * but a link on another website must not trigger them.
 */
class RefuseCrossSite implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        // Plain http and older browsers send no Sec-Fetch-Site, so compare the referring host instead.
        $from = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $own = [$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)];

        if ($site === 'cross-site' || ($site === null && is_string($from) && !in_array($from, $own, true))) {
            return redirect('/');
        }

        return $next($request);
    }
}
