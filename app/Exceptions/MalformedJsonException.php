<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * 400 malformed_json: the API request's body is not a JSON object, or it looks
 * like JSON but was sent without a JSON Content-Type. RejectMalformedJson throws
 * it before authentication (04 API Design, Precedence).
 */
final class MalformedJsonException extends BadRequestHttpException
{
    public static function notJson(): self
    {
        return new self(__('errors.api.malformed_json'));
    }

    public static function notAnObject(): self
    {
        return new self(__('errors.api.not_an_object'));
    }

    public static function missingContentType(): self
    {
        return new self(__('errors.api.json_without_content_type'));
    }
}
