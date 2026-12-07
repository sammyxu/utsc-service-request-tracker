<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The two roles from the brief. Each user has exactly one, set only by the
 * seeders (and by SSO group membership in production).
 */
enum Role: string
{
    case Requester = 'requester';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Requester => 'Requester',
            self::Agent => 'Agent',
        };
    }
}
