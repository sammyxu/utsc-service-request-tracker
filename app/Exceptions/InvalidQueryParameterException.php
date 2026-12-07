<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * 400 invalid_query_parameter: one or more list filters (state, assigned, page,
 * per_page) have a value the API does not accept. The web Request Queue ignores
 * such values instead (04 API Design, Filters, Sorting and Pagination).
 */
final class InvalidQueryParameterException extends BadRequestHttpException
{
    /**
     * @param  array<string, list<string>>  $errors  each bad parameter's messages, in parameter order
     */
    public function __construct(private readonly array $errors)
    {
        $names = array_keys($errors);

        parent::__construct(trans_choice('errors.api.invalid_query', count($names), ['list' => implode(' | ', $names)]));
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
