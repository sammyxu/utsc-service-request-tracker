{{--
    The Request Queue's "Filter Requests" form (S5): a GET form to
    /requests, labelled by its H2, in a tinted panel. State lists All States,
    then each state from ServiceRequestState::cases(); Assigned To lists
    Anyone, Me and Unassigned. All States and Anyone send empty values,
    meaning no filter. Only Apply Filters submits (the selects never submit
    on change, WCAG 3.2.2), and submitting starts again at page 1. Clear
    Filters links to /requests and shows only while a filter is applied. A
    GET form carries no CSRF token, which would only leak into the URL.

    :filters  App\Queries\ServiceRequestFilters: the applied values, which
              the selects show (an ignored, invalid value shows All States
              or Anyone)
--}}
@props(['filters'])
@php
    $stateOptions = ['' => __('requests.list.filters.all_states')];

    foreach (\App\Enums\ServiceRequestState::cases() as $state) {
        $stateOptions[$state->value] = $state->label();
    }

    $assignedOptions = [
        '' => __('requests.list.filters.anyone'),
        \App\Queries\ServiceRequestFilters::ASSIGNED_ME => __('requests.list.filters.me'),
        \App\Queries\ServiceRequestFilters::ASSIGNED_UNASSIGNED => __('requests.list.filters.unassigned'),
    ];
@endphp
<form method="get" action="{{ route('requests.index') }}" {{ $attributes->class(['panel', 'queue-filters']) }} aria-labelledby="queue-filters-title">
    <h2 id="queue-filters-title">{{ __('requests.list.filters.heading') }}</h2>
    <div class="queue-filters__fields">
        <x-field.select name="state" :label="__('requests.list.filters.state')" :options="$stateOptions" :selected="$filters->state?->value ?? ''" />
        <x-field.select name="assigned" :label="__('requests.list.filters.assigned')" :options="$assignedOptions" :selected="$filters->assigned ?? ''" />
        <div class="button-group button-group--stack-narrow queue-filters__actions">
            <x-button variant="secondary">{{ __('requests.list.filters.apply') }}</x-button>
            @if ($filters->isFiltered())
                <a href="{{ route('requests.index') }}" class="button-group__link">{{ __('requests.list.filters.clear') }}</a>
            @endif
        </div>
    </div>
</form>
