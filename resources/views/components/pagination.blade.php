{{--
    Pagination (S2, S5): shown only when there is more than one page.
    "Previous" is plain text on page 1 and "Next" on the last page; the
    current page reads "Page :current of :last" with aria-current="page".
    :paginator is a LengthAwarePaginator whose links already carry the list
    as read (App\Queries\ListServiceRequests appends
    ServiceRequestFilters::query()), so they keep the applied filters and
    nothing the list ignored. Copy: requests.list.* (lang/en/requests.php),
    shared with the list page titles ("My Requests | Page 2 of 3").
--}}
@props(['paginator'])
@if ($paginator->hasPages())
<nav {{ $attributes->class('pagination') }} aria-label="{{ __('requests.list.pagination') }}">
    <ul>
        <li>
            @if ($paginator->onFirstPage())
                <span class="pagination__inactive">{{ __('requests.list.previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('requests.list.previous') }}</a>
            @endif
        </li>
        <li><span class="pagination__current" aria-current="page">{{ __('requests.list.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span></li>
        <li>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('requests.list.next') }}</a>
            @else
                <span class="pagination__inactive">{{ __('requests.list.next') }}</span>
            @endif
        </li>
    </ul>
</nav>
@endif
