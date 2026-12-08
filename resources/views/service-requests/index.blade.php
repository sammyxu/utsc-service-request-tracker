{{--
    S2 My Requests (requesters) and S5 Request Queue (agents): GET /requests,
    Web\ServiceRequestController@index. One view, by role (D-29).

    $user      App\Models\User: the signed-in user
    $requests  LengthAwarePaginator<int, App\Models\ServiceRequest>, 15 a page,
               newest activity first, its links carrying $filters->query()
               (the applied filters only, never a value the list ignored);
               requester and assignedAgent are loaded
    $filters   App\Queries\ServiceRequestFilters: the applied state (?enum),
               assigned (?App\Enums\AssignedFilter) and page; always empty for
               requesters. isFiltered() helps with Clear Filters.
    The layout's viewer and showEnvironmentBanner come from the view composer.

    The page title carries the applied filters and, from page 2, the page:
    "Request Queue | In Progress | Assigned to Me | Page 2 of 3". In place of
    the table: "No Requests Yet" (nothing at all), "No Matching Requests"
    (filters match nothing) or, for a page number past the end of a list
    that has requests, "No Requests on This Page" with a link to its last
    page (filters kept).
--}}
@php
    $isQueue = $user->role === \App\Enums\Role::Agent;
    $listHeading = __($isQueue ? 'requests.list.queue' : 'requests.list.my_requests');
    $pageLabel = __('requests.list.page', ['current' => $requests->currentPage(), 'last' => $requests->lastPage()]);

    $assignedTitle = match ($filters->assigned) {
        \App\Enums\AssignedFilter::Me => __('requests.list.filters.title_me'),
        \App\Enums\AssignedFilter::Unassigned => __('requests.list.filters.title_unassigned'),
        default => null,
    };
    $listTitle = implode(' | ', array_filter([
        $listHeading,
        $filters->state?->label(),
        $assignedTitle,
        $requests->currentPage() > 1 ? $pageLabel : null,
    ]));

    $summary = [
        trans_choice('requests.list.showing', $requests->total(), [
            'first' => number_format((int) $requests->firstItem()),
            'last' => number_format((int) $requests->lastItem()),
            'total' => number_format($requests->total()),
        ]),
    ];

    if ($isQueue) {
        $summary[] = __('requests.list.state_applied', [
            'state' => $filters->state?->label() ?? __('requests.list.filters.all_states'),
        ]);
        $summary[] = __('requests.list.assigned_applied', [
            'assigned' => match ($filters->assigned) {
                \App\Enums\AssignedFilter::Me => __('requests.list.filters.me'),
                \App\Enums\AssignedFilter::Unassigned => __('requests.list.filters.unassigned'),
                default => __('requests.list.filters.anyone'),
            },
        ]);
    }

    $summary[] = __('requests.list.sort');
    $hasNone = $requests->total() === 0;
@endphp
@extends('layouts.app', ['title' => $listTitle, 'width' => 'queue'])

@section('content')
    <x-page-header :heading="$listHeading">
        @if (! $isQueue && ! $hasNone)
            @can('create', \App\Models\ServiceRequest::class)
                <x-slot:actions>
                    <x-button :href="route('requests.create')">{{ __('requests.list.new_request') }}</x-button>
                </x-slot:actions>
            @endcan
        @endif
    </x-page-header>

    @if ($isQueue)
        <x-queue-filters :filters="$filters" />
    @endif

    @if ($requests->isNotEmpty())
        <x-request-table
            :requests="$requests"
            :user="$user"
            :caption="$isQueue ? __('requests.list.caption_queue') : __('requests.list.caption_mine', ['name' => $user->name])"
            :summary="$summary"
            :show-category="$isQueue"
        />
        <x-pagination :paginator="$requests" />
    @elseif (! $hasNone)
        <x-empty-state :heading="__('requests.list.empty.past_end_heading')">
            {{ __('requests.list.empty.past_end_text', ['last' => $requests->lastPage()]) }}
            <x-slot:actions>
                <a href="{{ $requests->url($requests->lastPage()) }}">{{ __('requests.list.empty.past_end_link', ['last' => $requests->lastPage()]) }}</a>
            </x-slot:actions>
        </x-empty-state>
    @elseif ($filters->isFiltered())
        <x-empty-state :heading="__('requests.list.empty.no_match_heading')">
            {{ __('requests.list.empty.no_match_text') }}
            <x-slot:actions>
                <a href="{{ route('requests.index') }}">{{ __('requests.list.filters.clear') }}</a>
            </x-slot:actions>
        </x-empty-state>
    @elseif ($isQueue)
        <x-empty-state :heading="__('requests.list.empty.queue_heading')">
            {{ __('requests.list.empty.queue_text') }}
        </x-empty-state>
    @else
        <x-empty-state :heading="__('requests.list.empty.mine_heading')">
            {{ __('requests.list.empty.mine_text') }}
            @can('create', \App\Models\ServiceRequest::class)
                <x-slot:actions>
                    <x-button :href="route('requests.create')">{{ __('requests.list.new_request') }}</x-button>
                </x-slot:actions>
            @endcan
        </x-empty-state>
    @endif
@endsection
