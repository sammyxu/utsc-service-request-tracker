<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\ServiceRequestState;

/**
 * The list filters (04 API Design, Filters, Sorting and Pagination): one state,
 * an assignment filter and the page. Filters only narrow what visibleTo already
 * allows; there is no filter that widens it.
 */
final readonly class ServiceRequestFilters
{
    /** assigned=me: assigned to the signed-in user (always empty for requesters). */
    public const ASSIGNED_ME = 'me';

    /** assigned=unassigned: no assigned agent. */
    public const ASSIGNED_UNASSIGNED = 'unassigned';

    public const ASSIGNED_VALUES = [self::ASSIGNED_ME, self::ASSIGNED_UNASSIGNED];

    /**
     * @param  self::ASSIGNED_ME|self::ASSIGNED_UNASSIGNED|null  $assigned
     */
    public function __construct(
        public ?ServiceRequestState $state = null,
        public ?string $assigned = null,
        public int $page = 1,
    ) {}

    /**
     * The web's reading of the query string: an invalid value is ignored, never
     * reported (S5). Only a single string counts, so ?state[]=new is ignored too,
     * and an empty value means no filter. The API reports invalid values instead
     * (400 invalid_query_parameter).
     */
    public static function lenient(mixed $state, mixed $assigned, mixed $page): self
    {
        $page = is_string($page) ? filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        return new self(
            state: is_string($state) ? ServiceRequestState::tryFrom($state) : null,
            assigned: is_string($assigned) && in_array($assigned, self::ASSIGNED_VALUES, true) ? $assigned : null,
            page: is_int($page) ? $page : 1,
        );
    }

    /**
     * Whether any filter is applied (the page does not count).
     */
    public function isFiltered(): bool
    {
        return $this->state !== null || $this->assigned !== null;
    }

    /**
     * The applied filters as query parameters, for links that keep them.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return array_filter([
            'state' => $this->state?->value,
            'assigned' => $this->assigned,
        ], fn (?string $value): bool => $value !== null);
    }
}
