<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\HistoryEntry;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Collection;

/**
 * A request's History, oldest first (created_at, then id), with the people each
 * entry names loaded at once. It only reads.
 */
final class ListHistoryEntries
{
    /**
     * @return Collection<int, HistoryEntry>
     */
    public function handle(ServiceRequest $serviceRequest): Collection
    {
        return $serviceRequest->history()
            ->with(['actor', 'fromAgent', 'toAgent'])
            ->get();
    }
}
