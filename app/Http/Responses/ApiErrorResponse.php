<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Enums\ErrorCode;
use App\Exceptions\DomainRuleException;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\InvalidQueryParameterException;
use App\Exceptions\MalformedJsonException;
use App\Support\CorrelationId;
use App\Support\ErrorStatus;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The one JSON error envelope (D-18; 04 API Design, Error Envelope):
 *
 *     {"message": ..., "code": ..., [errors or extensions], "correlation_id": ...}
 *
 * message is user-safe sentence-case copy, code a stable ErrorCode, and
 * correlation_id the same ULID as the X-Correlation-ID header and the log lines.
 * An error body never carries exception class names, SQL, file paths, stack
 * traces or anything from a request the caller cannot see, and a 500 is always
 * generic, whatever APP_DEBUG says.
 */
final class ApiErrorResponse
{
    /**
     * The status of a field-validation failure, and of a missing required note
     * (D-15, confirmed by Sam on 2026-12-06). Set it to 400 to answer invalid
     * fields with 400 instead: nothing else changes.
     */
    public const VALIDATION_STATUS = 422;

    /**
     * Every API body: URLs and names read as they are.
     */
    public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * Whether an exception during this request is answered with the envelope:
     * anything under /api, and any request that asks for JSON.
     */
    public static function wanted(Request $request): bool
    {
        return $request->is('api', 'api/*') || $request->expectsJson();
    }

    /**
     * @param  array<string, mixed>  $extensions  envelope members between code and correlation_id, such as errors
     * @param  array<string, mixed>  $headers
     */
    public static function make(int $status, ErrorCode $code, string $message, array $extensions = [], array $headers = []): JsonResponse
    {
        $correlationId = CorrelationId::current();

        return new JsonResponse(
            ['message' => $message, 'code' => $code->value, ...$extensions, 'correlation_id' => $correlationId],
            $status,
            [...$headers, CorrelationId::HEADER => $correlationId],
            self::JSON_FLAGS,
        );
    }

    /**
     * The envelope for an exception, after Laravel has turned authorization and
     * model-not-found exceptions into HTTP exceptions. Null leaves the exception
     * to Laravel: only an HttpResponseException, which already carries its response.
     */
    public static function fromThrowable(Throwable $exception, Request $request): ?JsonResponse
    {
        return match (true) {
            $exception instanceof HttpResponseException => null,
            $exception instanceof DomainRuleException => self::domainRule($exception),
            $exception instanceof ValidationException => self::validation($exception->errors()),
            $exception instanceof AuthenticationException => self::make(
                401, ErrorCode::Unauthenticated, __('errors.api.unauthenticated'), [], ['WWW-Authenticate' => 'Bearer'],
            ),
            $exception instanceof InvalidCredentialsException => self::make(
                401, ErrorCode::InvalidCredentials, $exception->getMessage(), [], $exception->getHeaders(),
            ),
            $exception instanceof MalformedJsonException => self::make(400, ErrorCode::MalformedJson, $exception->getMessage()),
            $exception instanceof InvalidQueryParameterException => self::make(
                400, ErrorCode::InvalidQueryParameter, $exception->getMessage(), ['errors' => $exception->errors()],
            ),
            $exception instanceof HttpExceptionInterface => self::http($exception, $request),
            default => self::serverError(),
        };
    }

    /**
     * 422 validation_failed, listing every invalid field.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    public static function validation(array $errors, int $status = self::VALIDATION_STATUS): JsonResponse
    {
        $fields = array_keys($errors);
        $message = trans_choice('errors.api.validation_failed', count($fields), ['list' => implode(' | ', $fields)]);

        return self::make($status, ErrorCode::ValidationFailed, $message, ['errors' => array_map('array_values', $errors)]);
    }

    /**
     * A broken domain rule: its own status, code, message and extensions. The
     * one with a field, a missing required note, has the shape of a validation
     * failure on that field.
     */
    private static function domainRule(DomainRuleException $exception): JsonResponse
    {
        $field = $exception->field();

        if ($field !== null) {
            $message = trans_choice('errors.api.validation_failed', 1, ['list' => $field]);

            return self::make($exception->status(), $exception->errorCode(), $message, [
                'errors' => [$field => [$exception->getMessage()]],
                ...$exception->extensions(),
            ]);
        }

        return self::make($exception->status(), $exception->errorCode(), $exception->getMessage(), $exception->extensions());
    }

    private static function http(HttpExceptionInterface $exception, Request $request): JsonResponse
    {
        $status = $exception->getStatusCode();
        $headers = $exception->getHeaders();

        return match (true) {
            $status === 403 => self::make(403, ErrorCode::Forbidden, self::forbiddenMessage($exception), [], $headers),
            $status === 404 => self::notFound($request, $headers),
            $status === 405 => self::methodNotAllowed($request, $headers),
            $status === 413 => self::make(413, ErrorCode::PayloadTooLarge, __('errors.api.payload_too_large'), [], $headers),
            $status === 429 => self::rateLimited($request, $headers),
            $status === 503 => self::make(503, ErrorCode::ServiceUnavailable, __('errors.api.service_unavailable'), [], $headers),
            ErrorStatus::isServerFailure($status) => self::serverError($status),
            default => self::make($status, ErrorCode::HttpError, __('errors.api.http_error', [
                'status' => $status,
                'reason' => SymfonyResponse::$statusTexts[$status] ?? 'Client Error',
            ]), [], $headers),
        };
    }

    /**
     * The policy's own message ("Only requesters can submit requests."). A 403
     * without one, such as abort(403), gets the general permission message.
     */
    private static function forbiddenMessage(HttpExceptionInterface $exception): string
    {
        $message = $exception instanceof AccessDeniedHttpException ? $exception->getMessage() : '';

        return $message === '' || $message === 'This action is unauthorized.' ? __('errors.forbidden') : $message;
    }

    /**
     * 404 request_not_found on any request route, whether the id does not exist or
     * belongs to someone the caller cannot see: the two bodies are identical apart
     * from correlation_id (D-16). Anywhere else, not_found.
     *
     * @param  array<string, mixed>  $headers
     */
    private static function notFound(Request $request, array $headers): JsonResponse
    {
        $routeName = $request->route()?->getName() ?? '';

        return str_starts_with($routeName, 'api.v1.requests.')
            ? self::make(404, ErrorCode::RequestNotFound, __('errors.api.request_not_found'), [], $headers)
            : self::make(404, ErrorCode::NotFound, __('errors.api.not_found'), [], $headers);
    }

    /**
     * 405 with the Allow header the router set, the same methods in allowed_methods,
     * and, for PUT or PATCH on a request, where state changes go instead.
     *
     * @param  array<string, mixed>  $headers
     */
    private static function methodNotAllowed(Request $request, array $headers): JsonResponse
    {
        $allow = is_string($headers['Allow'] ?? null) ? $headers['Allow'] : '';
        $allowed = array_values(array_filter(array_map('trim', explode(',', $allow))));

        $message = __('errors.api.method_not_allowed', [
            'method' => $request->getMethod(),
            'allowed' => implode(' | ', $allowed),
        ]);

        if (in_array($request->getMethod(), ['PUT', 'PATCH'], true) && preg_match('~^api/v1/requests/(\d+)$~', $request->path(), $match) === 1) {
            $message .= ' '.__('errors.api.method_not_allowed_request_hint', ['id' => $match[1]]);
        }

        return self::make(405, ErrorCode::MethodNotAllowed, $message, ['allowed_methods' => $allowed], $headers);
    }

    /**
     * 429 with Retry-After and the rate-limit headers kept, and the wait in retry_after.
     *
     * @param  array<string, mixed>  $headers
     */
    private static function rateLimited(Request $request, array $headers): JsonResponse
    {
        $retryAfter = $headers['Retry-After'] ?? 0;
        $seconds = is_numeric($retryAfter) ? (int) $retryAfter : 0;

        $key = in_array($request->route()?->getName(), ['api.v1.tokens.store', 'login.store'], true)
            ? 'errors.api.rate_limited_sign_in'
            : 'errors.api.rate_limited';

        return self::make(429, ErrorCode::RateLimited, trans_choice($key, $seconds, ['seconds' => $seconds]), ['retry_after' => $seconds], $headers);
    }

    /**
     * The generic 500: no exception message, class, SQL, path or trace, only the
     * reference that finds the log line. The exception itself is reported, with
     * its stack trace, by the handler.
     */
    private static function serverError(int $status = 500): JsonResponse
    {
        return self::make($status, ErrorCode::ServerError, __('errors.api.server_error', ['reference' => CorrelationId::current()]));
    }
}
