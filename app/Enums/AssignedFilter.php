<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The list's "Assigned To" filter (04 API Design, Filters, Sorting and
 * Pagination): the caller's own requests, or the unassigned ones. No value means
 * Anyone. For a requester, Me is always empty: requesters are never assigned.
 */
enum AssignedFilter: string
{
    case Me = 'me';
    case Unassigned = 'unassigned';

    public function label(): string
    {
        return match ($this) {
            self::Me => 'Me',
            self::Unassigned => 'Unassigned',
        };
    }
}
