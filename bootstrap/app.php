<?php

declare(strict_types=1);

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RejectApiOptions;
use App\Http\Middleware\RejectMalformedJson;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Responses\ApiErrorResponse;
use App\Http\Responses\DomainRejectionRedirect;
use App\Http\Responses\ServerErrorPage;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\CorrelationId;
use App\Support\ErrorStatus;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The ids a rejection log line may carry: who asked, on which route and request.
 * Never input: no email, title, description or note (SD-21).
 *
 * @return array{user_id: int|null, route: string|null, service_request_id: int|null}
 */
$rejectionContext = static function (Request $request): array {
    $user = $request->user();
    $serviceRequest = $request->route('serviceRequest');

    return [
        'user_id' => $user instanceof User ? $user->id : null,
        'route' => $request->route()?->getName(),
        'service_request_id' => $serviceRequest instanceof ServiceRequest ? $serviceRequest->id : null,
    ];
};

/**
 * The health check's path: its route, and the one address maintenance mode never closes.
 */
$healthCheck = '/up';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Registered outside the web group, so a health check starts no session.
        then: fn () => Route::get($healthCheck, HealthController::class)->name('health'),
    )
    ->withMiddleware(function (Middleware $middleware) use ($healthCheck): void {
        // The auth middleware sends guests to Sign In; the guest middleware sends
        // anyone already signed in to their home page.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('requests.index'));

        // First of all, so every response and every log line carries the correlation ID;
        // then the security headers, so every response leaves with them, errors included.
        $middleware->prepend([AssignCorrelationId::class, SecurityHeaders::class]);

        // After HandleCors, which answers CORS preflights: a plain OPTIONS on an API URL is the JSON 405.
        $middleware->append(RejectApiOptions::class);

        // Every API response is JSON, and a broken body is rejected before authentication.
        $middleware->api(prepend: [ForceJsonResponse::class, RejectMalformedJson::class]);

        // Outside local and testing, only APP_URL's host and its subdomains are trusted
        // (SD-27): a request with any other Host header, /up included, is refused with
        // a 400 (the 4xx fallback page, or the API's http_error envelope), and no link,
        // redirect or Location header is ever built from that host.
        $middleware->trustHosts();

        // While php artisan down is on, every page gets the S8 503 page and every API
        // call the 503 service_unavailable envelope, both with the correlation ID;
        // the health check keeps answering.
        $middleware->preventRequestsDuringMaintenance(except: [$healthCheck]);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($rejectionContext): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => ApiErrorResponse::wanted($request));

        // Reporting. An HTTP exception is an expected answer (403, 404, 419, 429,
        // maintenance's 503 and the rest) and is not reported, unless it is a failure
        // on the server's side (any 5xx but 503, such as abort(502)): that is reported
        // like any unexpected exception, with its stack trace and the correlation ID,
        // so the Reference on its page or in its envelope finds a log line (S8, SD-20).
        $exceptions->stopIgnoring(HttpException::class);
        $exceptions->dontReportWhen(
            fn (Throwable $exception): bool => $exception instanceof HttpExceptionInterface
                && ! ErrorStatus::isServerFailure($exception->getStatusCode()),
        );

        // Logging first, for the web and the API alike; each returns null, so rendering
        // carries on below. A broken domain rule is an expected outcome, never reported
        // as an error (ShouldntReport): it is logged at info with its code (SD-21).
        $exceptions->render(function (DomainRuleException $exception, Request $request) use ($rejectionContext): null {
            Log::info('domain.rejected', [
                'code' => $exception->errorCode()->value,
                'status' => $exception->status(),
                ...$rejectionContext($request),
            ]);

            return null;
        });

        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) use ($rejectionContext): null {
            Log::info('authz.denied', $rejectionContext($request));

            return null;
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request): null {
            $route = $request->route()?->getName();

            if (in_array($route, ['api.v1.tokens.store', 'login.store'], true)) {
                Log::info('auth.throttled', ['route' => $route, 'ip' => $request->ip()]);
            }

            return null;
        });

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
                ->with('information', $message);
        });

        // Web Sign In: a throttled attempt goes back to Sign In with the wait on Email
        // Address, never to the 429 page. Every other throttled route gets null here.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request): ?RedirectResponse {
            if (! $request->routeIs('login.store')) {
                return null;
            }

            $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 60);

            return redirect()->route('login')
                ->withErrors(['email' => trans_choice('auth.throttle', $seconds, ['seconds' => $seconds])])
                ->withInput($request->only('email'));
        });

        // Web: a change the lifecycle or the assignment rules refused goes back to the
        // request's detail page, with the message in the error summary and the typed
        // input kept (logged above). JSON callers get null here, so the API's envelope applies.
        $exceptions->render(
            fn (DomainRuleException $exception, Request $request): ?RedirectResponse => DomainRejectionRedirect::render($exception, $request),
        );

        // Web: any other unexpected failure gets the generic 500 page with the Reference,
        // whatever APP_DEBUG says (SD-20). JSON callers, HTTP exceptions and the redirects
        // above get null here, so their own rendering applies.
        $exceptions->render(
            fn (Throwable $exception, Request $request): ?Response => ServerErrorPage::render($exception, $request),
        );

        // The API's envelope, for every status. Requests that do not want JSON are
        // left for the web error pages.
        $exceptions->render(function (Throwable $exception, Request $request): ?Response {
            return ApiErrorResponse::wanted($request) ? ApiErrorResponse::fromThrowable($exception, $request) : null;
        });

        // Every error response, web and API, carries the correlation ID.
        $exceptions->respond(function (Response $response): Response {
            $response->headers->set(CorrelationId::HEADER, CorrelationId::current());

            return $response;
        });
    })->create();
