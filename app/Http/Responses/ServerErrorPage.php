<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Exceptions\DomainRuleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The web side of an unexpected failure (S8; 05 Security and Privacy Design,
 * Error Handling, SD-20): the generic 500 page with the Reference, whatever
 * APP_DEBUG says, so a browser never sees an exception message, class, file
 * path or stack trace. With APP_DEBUG off Laravel already renders this view;
 * with it on, Laravel would show its debug page instead, so this renderer
 * answers first. Reporting is not affected: the exception is still logged
 * with its stack trace and the correlation ID.
 *
 * It returns null, leaving Laravel's (or another renderer's) answer in place,
 * for JSON callers (the API renders its own 500) and for everything that is
 * not an unexpected failure: HTTP exceptions (403, 404, 419, 429, 503 and the
 * rest render their own S8 views), redirects for validation and for guests,
 * HTTP responses thrown on purpose and domain rejections.
 */
final class ServerErrorPage
{
    public static function render(Throwable $exception, Request $request): ?Response
    {
        if ($request->is('api', 'api/*') || $request->expectsJson()) {
            return null;
        }

        if ($exception instanceof HttpExceptionInterface
            || $exception instanceof HttpResponseException
            || $exception instanceof ValidationException
            || $exception instanceof AuthenticationException
            || $exception instanceof DomainRuleException) {
            return null;
        }

        return response()->view('errors.500', ['errors' => new ViewErrorBag], 500);
    }
}
