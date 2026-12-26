<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SetActiveLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request):((Response|RedirectResponse)) $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        if ((setting('general.auto_language_detection', false) && !$request->hasCookie('lang'))) {
            $preferredLanguage = $request->getPreferredLanguage(array_keys(config('phpvms.languages')));
        } else {
            $preferredLanguage = $request->cookie('lang', config('app.locale', 'en'));
        }

        App::setLocale($preferredLanguage);

        return $next($request);
    }
}
