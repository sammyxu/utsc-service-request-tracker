<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;
use App\Models\User;
use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * A broken domain rule: an expected, safe rejection that the actions raise inside
 * their transaction, so nothing is written. Each subclass names one rule and
 * carries the status, error code, message and extra envelope members the API
 * returns (04 API Design, Error Envelope). It is an outcome, not a fault, so it is
 * never reported as an error.
 */
abstract class DomainRuleException extends RuntimeException implements ShouldntReport
{
    /**
     * The HTTP status the rejection travels with: 403, 409 or 422.
     */
    abstract public function status(): int;

    abstract public function errorCode(): ErrorCode;

    /**
     * The extra members of the error envelope, such as current_state.
     *
     * @return array<string, mixed>
     */
    public function extensions(): array
    {
        return [];
    }

    /**
     * The input field the message belongs to, when there is one.
     */
    public function field(): ?string
    {
        return null;
    }

    /**
     * An agent as error bodies show one: like a history actor, without the email.
     *
     * @return array{id: int, name: string, role: string}|null
     */
    protected static function agentSummary(?User $agent): ?array
    {
        if ($agent === null) {
            return null;
        }

        return ['id' => $agent->id, 'name' => $agent->name, 'role' => $agent->role->value];
    }
}
