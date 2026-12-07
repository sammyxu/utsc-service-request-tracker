<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ServiceRequest;
use App\Queries\ServiceRequestFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * One page of requests (04 API Design, Collection Envelope): data, links (first,
 * last, prev, next, keeping the filters) and meta. meta drops Laravel's
 * HTML-style page links and path, and echoes the filters that were applied.
 * Items carry every request field except history.
 */
final class ServiceRequestCollection extends ResourceCollection
{
    /**
     * @var class-string<ServiceRequestResource>
     */
    public $collects = ServiceRequestResource::class;

    /**
     * @param  LengthAwarePaginator<int, ServiceRequest>  $page
     */
    public function __construct(LengthAwarePaginator $page, private readonly ServiceRequestFilters $filters)
    {
        parent::__construct($page);
    }

    /**
     * @param  array<string, mixed>  $paginated
     * @param  array{links: array<string, string|null>, meta: array<string, mixed>}  $default
     * @return array{links: array<string, string|null>, meta: array<string, mixed>}
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'links' => $default['links'],
            'meta' => [
                'current_page' => $paginated['current_page'] ?? null,
                'per_page' => $paginated['per_page'] ?? null,
                'from' => $paginated['from'] ?? null,
                'to' => $paginated['to'] ?? null,
                'total' => $paginated['total'] ?? null,
                'last_page' => $paginated['last_page'] ?? null,
                'filters' => $this->filters->toArray(),
            ],
        ];
    }
}
