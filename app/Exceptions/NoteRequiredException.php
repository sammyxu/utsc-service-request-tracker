<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Http\Responses\ApiErrorResponse;

/**
 * 422 validation_failed on note: the rule needs a note (a hold reason, resolution
 * notes or a reason for reopening) and none was given. The message is the rule's
 * own, from app/Lifecycle/Lifecycle.php. Its status follows the one switch for
 * field validation, ApiErrorResponse::VALIDATION_STATUS (D-15).
 */
final class NoteRequiredException extends DomainRuleException
{
    public function status(): int
    {
        return ApiErrorResponse::VALIDATION_STATUS;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::ValidationFailed;
    }

    public function field(): string
    {
        return 'note';
    }
}
