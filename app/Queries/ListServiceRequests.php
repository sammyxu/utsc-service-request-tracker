<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\AssignedFilter;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * One page of the requests a user may see: My Requests for a requester, the
 * Request Queue for an agent (D-29). Visibility comes first (requesters see only
 * their own), then the filters narrow it. The order is fixed, most recent
 * activity first with the id as the tie-break, so pages are stable. The web and
 * the API share it. Its pagination links carry the list as read
 * (ServiceRequestFilters::query()), never the raw query string, so a value the
 * list ignored is never carried into Next or Previous.
 */
final class ListServiceRequests
{
    /**
     * @return LengthAwarePaginator<int, ServiceRequest>
     */
    public function handle(User $viewer, ServiceRequestFilters $filters): LengthAwarePaginator
    {
        $query = ServiceRequest::query()
            ->visibleTo($viewer)
            ->with(['requester', 'assignedAgent']);

        if ($filters->state !== null) {
            $query->where('state', $filters->state);
        }

        match ($filters->assigned) {
            AssignedFilter::Me => $query->where('assigned_agent_id', $viewer->id),
            AssignedFilter::Unassigned => $query->whereNull('assigned_agent_id'),
            null => null,
        };

        return $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($filters->perPage, ['*'], 'page', $filters->page)
            ->appends($filters->query());
    }
}
