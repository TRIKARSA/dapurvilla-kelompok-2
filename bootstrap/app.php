<?php
use Illuminate\Foundation\Application;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\RequireTwoFactor;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        // Cloudflare terminates TLS; trust only Docker bridge proxies configured by the operator.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: explode(',', $proxies));
        }
        $middleware->redirectGuestsTo('/login');
        $middleware->validateCsrfTokens(except: ['webhooks/midtrans']);
        $middleware->web(append: [RequireTwoFactor::class]);
        $middleware->alias(['customer' => EnsureCustomer::class]);
    })
    ->withExceptions(fn (Exceptions $exceptions) => $exceptions->dontFlash(['code']))
    ->create();
