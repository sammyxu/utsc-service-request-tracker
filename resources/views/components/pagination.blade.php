{{--
    Pagination (S2, S5): shown only when there is more than one page.
    "Previous" is plain text on page 1 and "Next" on the last page; the
    current page reads "Page :current of :last" with aria-current="page".
    :paginator is a LengthAwarePaginator; call ->withQueryString() on it so
    the links keep the filters.
--}}
@props(['paginator'])
@if ($paginator->hasPages())
<nav {{ $attributes->class('pagination') }} aria-label="Pagination">
    <ul>
        <li>
            @if ($paginator->onFirstPage())
                <span class="pagination__inactive">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
        </li>
        <li><span class="pagination__current" aria-current="page">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span></li>
        <li>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="pagination__inactive">Next</span>
            @endif
        </li>
    </ul>
</nav>
@endif
