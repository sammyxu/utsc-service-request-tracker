<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Registered outside the web group, so a health check starts no session.
        then: fn () => Route::get('/up', HealthController::class)->name('health'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The auth middleware sends guests to Sign In; the guest middleware sends
        // anyone already signed in to their home page.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('requests.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Web: a guest on a protected page goes to Sign In with a message, and back to
        // that page after signing in (redirect()->guest() remembers it). After a form
        // post, the message says the change was not saved. JSON callers get null here,
        // so the API's 401 applies.
        $exceptions->render(function (AuthenticationException $exception, Request $request): ?RedirectResponse {
            if ($request->is('api', 'api/*') || $request->expectsJson()) {
                return null;
            }

            $message = in_array($request->method(), ['GET', 'HEAD'], true)
                ? __('auth.sign_in_to_continue')
                : __('auth.session_ended');

            return redirect()->guest($exception->redirectTo($request) ?? route('login'))
                ->with('info', $message);
        });

        // Web Sign In: a throttled attempt goes back to Sign In with the wait on Email
        // Address, never to the 429 page. Every other throttled route gets null here.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request): ?RedirectResponse {
            if (! $request->routeIs('login.store')) {
                return null;
            }

            $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 60);

            Log::info('auth.throttled', ['route' => 'login.store']);

            return redirect()->route('login')
                ->withErrors(['email' => trans_choice('auth.throttle', $seconds, ['seconds' => $seconds])])
                ->withInput($request->only('email'));
        });
    })->create();
