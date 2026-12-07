<?php

declare(strict_types=1);

namespace App\Enums;

use App\Lifecycle\Lifecycle;

/**
 * The states of the brief's lifecycle table (03 Domain and Data Design, States).
 * The rules between them are in App\Lifecycle\Lifecycle. To change either, see
 * README > Lifecycle > Changing the Lifecycle.
 */
enum ServiceRequestState: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InProgress => 'In Progress',
            self::OnHold => 'On Hold',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /**
     * Whether a request in this state always has an assigned agent. Closed keeps
     * the agent who held the request.
     */
    public function requiresAssignedAgent(): bool
    {
        return match ($this) {
            self::New => false,
            self::InProgress, self::OnHold, self::Resolved, self::Closed => true,
        };
    }

    /**
     * Whether entering this state sets resolved_at.
     */
    public function setsResolvedAt(): bool
    {
        return match ($this) {
            self::Resolved => true,
            self::New, self::InProgress, self::OnHold, self::Closed => false,
        };
    }

    /**
     * Final means no rule leaves the state, so the lifecycle decides it.
     */
    public function isFinal(): bool
    {
        return Lifecycle::isFinal($this);
    }
}
