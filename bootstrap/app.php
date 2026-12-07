<?php

declare(strict_types=1);

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RejectApiOptions;
use App\Http\Middleware\RejectMalformedJson;
use App\Http\Responses\ApiErrorResponse;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\CorrelationId;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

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

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        // Registered outside the web group, so a health check starts no session.
        then: fn () => Route::get('/up', HealthController::class)->name('health'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First of all, so every response and every log line carries the correlation ID.
        $middleware->prepend(AssignCorrelationId::class);

        // After HandleCors, which answers CORS preflights: a plain OPTIONS on an API URL is the JSON 405.
        $middleware->append(RejectApiOptions::class);

        // Every API response is JSON, and a broken body is rejected before authentication.
        $middleware->api(prepend: [ForceJsonResponse::class, RejectMalformedJson::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($rejectionContext): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => ApiErrorResponse::wanted($request));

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
