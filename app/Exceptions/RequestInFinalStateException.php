<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;

/**
 * 409 request_in_final_state: the request is Closed, a final state, so its
 * assignment cannot change either.
 */
final class RequestInFinalStateException extends DomainRuleException
{
    private function __construct(string $message, private readonly ServiceRequestState $current)
    {
        parent::__construct($message);
    }

    public static function for(ServiceRequest $serviceRequest): self
    {
        $message = __('errors.request_in_final_state', [
            'number' => $serviceRequest->number,
            'state' => $serviceRequest->state->label(),
        ]);

        return new self($message, $serviceRequest->state);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::RequestInFinalState;
    }

    public function extensions(): array
    {
        return ['current_state' => $this->current->value];
    }
}
