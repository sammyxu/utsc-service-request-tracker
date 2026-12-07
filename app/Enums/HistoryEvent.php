<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The kinds of history entry. They travel as codes only (04 API Design, Codes
 * and Labels), and the History section turns each into a sentence, so the label
 * is never shown; it is here because every enum has one (02 Naming Conventions).
 */
enum HistoryEvent: string
{
    case Created = 'created';
    case AssigneeChanged = 'assignee_changed';
    case StateChanged = 'state_changed';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::AssigneeChanged => 'Assignee Changed',
            self::StateChanged => 'State Changed',
        };
    }
}
