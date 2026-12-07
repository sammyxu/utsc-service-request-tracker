<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The request lists: My Requests and the Request Queue on the web, and
 * GET /api/v1/requests. Scoped by visibleTo before anything else, then
 * filtered, then sorted by Last Updated, newest first, with the id as the
 * tie-breaker so pages never overlap (04 API Design, Filters, Sorting and
 * Pagination). It only reads.
 */
final class ListServiceRequests
{
    public const PER_PAGE = 15;

    /**
     * @return LengthAwarePaginator<int, ServiceRequest>
     */
    public function handle(User $viewer, ServiceRequestFilters $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        $query = ServiceRequest::query()
            ->visibleTo($viewer)
            ->with(['requester', 'assignedAgent']);

        if ($filters->state !== null) {
            $query->where('state', $filters->state);
        }

        if ($filters->assigned === ServiceRequestFilters::ASSIGNED_ME) {
            $query->where('assigned_agent_id', $viewer->id);
        } elseif ($filters->assigned === ServiceRequestFilters::ASSIGNED_UNASSIGNED) {
            $query->whereNull('assigned_agent_id');
        }

        return $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $filters->page);
    }
}
