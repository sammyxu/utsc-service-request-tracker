<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Enums\ServiceRequestState;
use App\Models\ServiceRequest;

/**
 * 409 stale_state: the request is no longer in the state the change was based
 * on. Either the client sent an out-of-date expected_state, or another change
 * reached the row first and the compare-and-swap matched nothing.
 */
final class StaleStateException extends DomainRuleException
{
    private function __construct(
        string $message,
        private readonly ServiceRequestState $expected,
        private readonly ServiceRequestState $current,
    ) {
        parent::__construct($message);
    }

    /**
     * Pass the request as it is now, freshly reloaded, so the message names its current state.
     */
    public static function for(ServiceRequest $serviceRequest, ServiceRequestState $expected): self
    {
        $message = __('errors.stale_state', [
            'number' => $serviceRequest->number,
            'state' => $serviceRequest->state->label(),
        ]);

        return new self($message, $expected, $serviceRequest->state);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::StaleState;
    }

    public function extensions(): array
    {
        return [
            'expected_state' => $this->expected->value,
            'current_state' => $this->current->value,
        ];
    }
}
