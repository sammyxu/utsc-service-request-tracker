<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Enums\ServiceRequestState;
use App\Lifecycle\Lifecycle;
use App\Models\ServiceRequest;

/**
 * 409 invalid_transition: no rule, for any role, moves the request from its
 * current state to the requested one. That covers a same-state request and any
 * change out of a final state.
 */
final class InvalidTransitionException extends DomainRuleException
{
    /**
     * @param  list<ServiceRequestState>  $allowed
     */
    private function __construct(
        string $message,
        private readonly ServiceRequestState $current,
        private readonly ServiceRequestState $requested,
        private readonly array $allowed,
    ) {
        parent::__construct($message);
    }

    public static function for(ServiceRequest $serviceRequest, ServiceRequestState $to): self
    {
        $from = $serviceRequest->state;
        $allowed = Lifecycle::targetsFrom($from);
        $labels = array_map(fn (ServiceRequestState $state): string => $state->label(), $allowed);

        // The same-state message comes before the final-state one, so Closed to Closed is "is already Closed."
        if ($to === $from) {
            $message = __('errors.same_state', ['number' => $serviceRequest->number, 'state' => $from->label()]);
        } elseif ($from->isFinal()) {
            $message = __('errors.final_state', ['number' => $serviceRequest->number, 'state' => $from->label()]);
        } else {
            $message = __('errors.invalid_transition', [
                'number' => $serviceRequest->number,
                'from' => $from->label(),
                'to' => $to->label(),
                'allowed' => implode(' | ', $labels),
            ]);
        }

        return new self($message, $from, $to, $allowed);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): ErrorCode
    {
        return ErrorCode::InvalidTransition;
    }

    public function extensions(): array
    {
        return [
            'current_state' => $this->current->value,
            'requested_state' => $this->requested->value,
            'allowed_next_states' => array_map(fn (ServiceRequestState $state): string => $state->value, $this->allowed),
        ];
    }
}
