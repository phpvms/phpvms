<?php

use App\Bootstrap\LoadEnvironmentVariables;
use App\Exceptions\AbstractHttpException;
use App\Exceptions\AssetNotFound;
use App\Exceptions\BrokenEnvironment;
use App\Exceptions\Converters\GenericExceptionAbstract;
use App\Exceptions\Converters\SymfonyException;
use App\Exceptions\Converters\ValidationException;
use App\Exceptions\SiteUnavailable;
use App\Exceptions\Unauthenticated;
use App\Features\LegacyAdmin\LegacyAbilityMiddleware;
use App\Features\LegacyAdmin\RequireAdminAccess;
use App\Features\Setup\Support\LegacyFiles;
use App\Http\Middleware\ApiAuth;
use App\Http\Middleware\ApiAuthOptional;
use App\Http\Middleware\CheckApiScope;
use App\Http\Middleware\DisableActivityLoggingByDefault;
use App\Http\Middleware\InstalledCheck;
use App\Http\Middleware\PreventRequestsDuringSetup;
use App\Http\Middleware\RespectAlternateVerbs;
use App\Http\Middleware\ResponseHeaders;
use App\Http\Middleware\SetActiveLanguage;
use App\Http\Middleware\SetActiveTheme;
use App\Http\Middleware\SetupGate;
use App\Support\PublicPath;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables as LaravelLoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as IlluminateValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException as SymfonyHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// Keep argument values out of exception traces, so request data and tokens never reach a log.
ini_set('zend.exception_ignore_args', '1');

// Before anything discovers commands or listeners.
if (($blocked = LegacyFiles::clean(dirname(__DIR__))) !== []) {
    $message = "phpvms cannot start. These files are left over from an older version of phpvms and were changed\n"
        ."on this site, or cannot be deleted. Move them out of the application folder (keep a copy of your changes), then try again:\n\n"
        .implode("\n", $blocked)."\n";

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message);
    } else {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    }

    exit(1);
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Prepend the activity-logging reset to both groups so every request
        // starts with logging disabled. EnableActivityLogging (and Filament's
        // panel boot hook) then opt in for the request that wants it. Required
        // for Octane safety — see config/octane.php and the change at
        // openspec/changes/switch-to-frankenphp-image/design.md.
        $middleware->prependToGroup('web', DisableActivityLoggingByDefault::class);
        $middleware->prependToGroup('api', DisableActivityLoggingByDefault::class);

        // Must come before everything else in both groups. The page fallback
        // route hides 405s (fallbacks are matched before Laravel's
        // alternate-verb check), and 405 is a routing answer -- deciding it
        // after InstalledCheck has run means a bare install replies 302.
        $middleware->prependToGroup('web', RespectAlternateVerbs::class);
        $middleware->prependToGroup('api', RespectAlternateVerbs::class);

        // Limiter `api`, see AppServiceProvider
        $middleware->throttleApi();

        // Before any StartSession, panel or web group (Livewire updates): file sessions while the database is fresh, admin routing by site state.
        // TrustProxies first, so its redirects keep the proxy's https scheme and host.
        // ResponseHeaders sits outside SetupGate so its early answers get the headers too.
        $middleware->prepend([TrustProxies::class, ResponseHeaders::class, SetupGate::class]);

        // A password change or reset ends the account's other sessions.
        $middleware->authenticateSessions();

        // Public API routes answer "not installed" before setup too.
        $middleware->appendToGroup('api', InstalledCheck::class);

        $middleware->appendToGroup('web', [
            InstalledCheck::class,
            SetActiveTheme::class,
            SetActiveLanguage::class,
        ]);

        // Keeps the update page reachable while setup has the site down.
        $middleware->replace(PreventRequestsDuringMaintenance::class, PreventRequestsDuringSetup::class);

        // 7.x add-ons put admin routes under /admin with nothing but `web`.
        $middleware->appendToGroup('web', RequireAdminAccess::class);

        $middleware->alias([
            'ability'            => LegacyAbilityMiddleware::class,
            'api.auth'           => ApiAuth::class,
            'api.auth.optional'  => ApiAuthOptional::class,
            'scope'              => CheckApiScope::class,
            'scopes'             => CheckApiScope::class,
            'role'               => RoleMiddleware::class,
            'permission'         => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->booted(function (): void {
        // Trust the reverse proxy (e.g. Caddy/nginx) that terminates TLS so
        // Request::isSecure() honours X-Forwarded-Proto and generated URLs use
        // https. Configured here (not in withMiddleware) because config is not
        // yet bound when the middleware closure runs, and trustProxies(at:) does
        // not accept a Closure. See config/http.php 'trusted_proxies'.
        $proxies = config('http.trusted_proxies');
        TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO |
            Request::HEADER_X_FORWARDED_AWS_ELB
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            AbstractHttpException::class,
            IlluminateValidationException::class,
            ModelNotFoundException::class,
            SymfonyHttpException::class,
            TokenMismatchException::class,
        ]);

        $exceptions->report(function (MissingAppKeyException $exception): bool {
            Log::critical('phpvms cannot start: '.BrokenEnvironment::missingKeyReason());

            return false;
        });

        //  Custom Rendering Logic
        $exceptions->render(function (Throwable $exception, Request $request) {

            if ($exception instanceof MissingAppKeyException) {
                // terminate() would build the cookie middleware again and throw a second time.
                app()->instance('middleware.disable', true);

                if (!$request->is('api/*')) {
                    return response(BrokenEnvironment::page(BrokenEnvironment::missingKeyReason()), 503);
                }
            }

            // Handle API Errors. Laravel has already reported (logged) the reportable ones.
            if ($request->is('api/*')) {
                if ($exception instanceof AbstractHttpException) {
                    return $exception->getResponse();
                }

                if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
                    return new AssetNotFound($exception)->getResponse();
                }

                if ($exception instanceof SymfonyHttpException) {
                    return new SymfonyException($exception)->getResponse();
                }

                if ($exception instanceof IlluminateValidationException) {
                    return new ValidationException($exception)->getResponse();
                }

                return new GenericExceptionAbstract($exception)->getResponse();
            }

            // A database outage must show the site-down page; this runs before the
            // theme is set because that can query the database too.
            if (SiteUnavailable::causedBy($exception)) {
                return SiteUnavailable::response();
            }

            // Handle Web Errors (Theme & Auth)
            new SetActiveTheme()->setTheme($request);

            if ($exception instanceof AbstractHttpException && $exception->getStatusCode() === 403) {
                return redirect()->guest('login');
            }

            // Return null to let the default Laravel handler take over for other cases
            return null;
        });

        // 3. Custom Unauthenticated Logic
        $exceptions->respond(function ($response, Throwable $exception, Request $request) {
            if (!$exception instanceof AuthenticationException) {
                return $response;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return new Unauthenticated()->getResponse();
            }

            return $response;
        });
    })
    ->withEvents([
        __DIR__.'/../app/Cron',
        __DIR__.'/../app/Listeners',
    ])
    ->create();

$app->bind(LaravelLoadEnvironmentVariables::class, LoadEnvironmentVariables::class);

PublicPath::apply($app);

return $app;
