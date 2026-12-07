<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The stable, machine-readable error codes that clients switch on (the `code`
 * member of every API error). Codes never change once released. The status
 * each one travels with is in 04 API Design, Status-Code Policy. Errors show
 * their message, never the label; it is here because every enum has one (02
 * Naming Conventions).
 */
enum ErrorCode: string
{
    // 400
    case MalformedJson = 'malformed_json';
    case InvalidQueryParameter = 'invalid_query_parameter';

    // 401
    case Unauthenticated = 'unauthenticated';
    case InvalidCredentials = 'invalid_credentials';

    // 403
    case Forbidden = 'forbidden';
    case NotAssignee = 'not_assignee';

    // 404
    case NotFound = 'not_found';
    case RequestNotFound = 'request_not_found';

    // 405
    case MethodNotAllowed = 'method_not_allowed';

    // 409
    case InvalidTransition = 'invalid_transition';
    case StaleState = 'stale_state';
    case AlreadyAssigned = 'already_assigned';
    case RequestInFinalState = 'request_in_final_state';

    // 413
    case PayloadTooLarge = 'payload_too_large';

    // 422
    case ValidationFailed = 'validation_failed';

    // 429
    case RateLimited = 'rate_limited';

    // 500 and 503
    case ServerError = 'server_error';
    case ServiceUnavailable = 'service_unavailable';

    // Any other 4xx
    case HttpError = 'http_error';

    public function label(): string
    {
        return match ($this) {
            self::MalformedJson => 'Malformed JSON',
            self::InvalidQueryParameter => 'Invalid Query Parameter',
            self::Unauthenticated => 'Unauthenticated',
            self::InvalidCredentials => 'Invalid Credentials',
            self::Forbidden => 'Forbidden',
            self::NotAssignee => 'Not the Assigned Agent',
            self::NotFound => 'Not Found',
            self::RequestNotFound => 'Request Not Found',
            self::MethodNotAllowed => 'Method Not Allowed',
            self::InvalidTransition => 'Invalid Transition',
            self::StaleState => 'Stale State',
            self::AlreadyAssigned => 'Already Assigned',
            self::RequestInFinalState => 'Request in Final State',
            self::PayloadTooLarge => 'Payload Too Large',
            self::ValidationFailed => 'Validation Failed',
            self::RateLimited => 'Rate Limited',
            self::ServerError => 'Server Error',
            self::ServiceUnavailable => 'Service Unavailable',
            self::HttpError => 'HTTP Error',
        };
    }
}
