<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * 401 invalid_credentials: POST /api/v1/tokens with an unknown email or a wrong
 * password. Both get the same message, so the API never reveals which accounts
 * exist (SD-05).
 */
final class InvalidCredentialsException extends HttpException
{
    public function __construct()
    {
        parent::__construct(401, __('errors.api.invalid_credentials'), null, ['WWW-Authenticate' => 'Bearer']);
    }
}
