<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;

/**
 * 422 validation_failed on note: the rule needs a note (a hold reason, resolution
 * notes or a reason for reopening) and none was given. The message is the rule's
 * own, from app/Lifecycle/Lifecycle.php.
 */
final class NoteRequiredException extends DomainRuleException
{
    public function status(): int
    {
        return 422;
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
