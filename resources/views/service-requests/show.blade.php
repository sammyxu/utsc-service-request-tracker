{{--
    S4 Request Detail, Requester View and S6 Request Detail, Agent View:
    GET /requests/{serviceRequest}, Web\ServiceRequestController@show. The
    status block, Latest Note, Details, Description, Actions (only what this
    viewer may do now, from $actions) and History.

    $user            App\Models\User: the signed-in user
    $serviceRequest  App\Models\ServiceRequest; requester and assignedAgent load on use
    $history         Collection<int, App\Models\HistoryEntry>, oldest first, with
                     actor, fromAgent and toAgent loaded
    $latestNote      ?App\Models\HistoryEntry: the entry that set the current state,
                     only when it has a note
    $actions         App\Support\AvailableActions: assignToMe, takeOver and
                     transitions (list<App\Lifecycle\TransitionRule> from
                     Lifecycle::availableTo()); transitionTo($state); any()
    $backUrl         string: the list URL last shown, filters and page kept

    A rejected change comes back here (04 API Design, Where Messages Appear):
    the error summary links "change" to #request-status and "note" to the note
    field of the form named by old('form_id'). A typed note whose form is no
    longer on the page is shown as text below the status line instead, and the
    summary's note link then goes to the status block too.
--}}
@php
    $isAgent = $user->role === \App\Enums\Role::Agent;
    $number = $serviceRequest->number;
    $state = $serviceRequest->state;
    $requester = $serviceRequest->requester;
    $holder = $serviceRequest->assignedAgent;
    $nameFor = fn (\App\Models\User $person): string => $person->id === $user->id
        ? __('requests.detail.you', ['name' => $person->name])
        : $person->name;

    // The status line: the line for this role and state, or the variant for who holds
    // the request when the state has variants, or the fallback (lang/en/requests.php).
    $statusBase = 'requests.status.'.$user->role->value.'.'.$state->value;
    $variants = match (true) {
        $holder === null => ['unassigned'],
        $holder->id === $user->id => ['mine', 'assigned'],
        default => ['other', 'assigned'],
    };
    $statusKey = 'requests.status.fallback';

    foreach ([...array_map(fn (string $variant): string => $statusBase.'.'.$variant, $variants), $statusBase] as $key) {
        if (trans()->has($key) && is_string(trans($key))) {
            $statusKey = $key;
            break;
        }
    }

    $statusLine = (string) __($statusKey, ['agent' => $holder?->name ?? '', 'requester' => $requester->name, 'state' => $state->label()]);
    $statusLink = str_contains($statusLine, ':link');

    // The changes made on this page and the ones that open a confirm step (S7), and the
    // note field of each form on the page by form_id: the S6 shared form, or one S4 form
    // per requester change, named by its action key (request-actions renders them).
    $pageRules = array_values(array_filter($actions->transitions, fn ($rule): bool => ! $rule->to->isFinal()));
    $confirmRules = array_values(array_filter($actions->transitions, fn ($rule): bool => $rule->to->isFinal()));
    $noteFields = [];

    foreach ($pageRules as $rule) {
        $noteFields += $isAgent
            ? [\App\Support\ElementIds::SHARED_FORM => \App\Support\ElementIds::SHARED_NOTE]
            : [$rule->action => \App\Support\ElementIds::note($rule->action)];
    }

    $formId = old('form_id');
    $noteOnPage = is_string($formId) && array_key_exists($formId, $noteFields);
    $typedNote = old('note');
    $unsavedNote = ! $noteOnPage && is_string($typedNote) && trim($typedNote) !== '' ? $typedNote : null;
    $anchors = [
        'change' => 'request-status',
        'note' => $noteOnPage ? $noteFields[$formId] : 'request-status',
        'to_state' => 'request-status',
        'expected_state' => 'request-status',
        'take_over_from' => 'request-status',
    ];

    // Actions shows only when this viewer has one (S4, S6). A request in a final state
    // offers neither role anything, so it has no Actions section, and its status line
    // alone says that no further changes can be made (DP-09).
    $showActions = $actions->any();

    $stateLabel = fn (?string $code): string => $code === null ? '' : (\App\Enums\ServiceRequestState::tryFrom($code)?->label() ?? $code);
@endphp
@extends('layouts.app', ['title' => $number.' | '.mb_substr($serviceRequest->title, 0, 60), 'width' => 'detail'])

@section('messages')
    <x-messages :anchors="$anchors" />
@endsection

@section('content')
    <x-back-link :href="$backUrl">{{ __('requests.detail.back.'.$user->role->value) }}</x-back-link>
    <x-eyebrow :items="[$number, $serviceRequest->category->label(), __('requests.detail.priority', ['priority' => $serviceRequest->priority->label()])]" />
    <h1>{{ $serviceRequest->title }}</h1>

    <x-request-status :state="$state">@if ($statusLink){{ \Illuminate\Support\Str::before($statusLine, ':link') }}<a href="{{ route('requests.create') }}">{{ __('requests.status.link') }}</a>{{ \Illuminate\Support\Str::after($statusLine, ':link') }}@else{{ $statusLine }}@endif</x-request-status>

    @if ($unsavedNote !== null)
        <x-unsaved-note :note="$unsavedNote" />
    @endif

    @if ($latestNote !== null)
        <x-latest-note :name="$latestNote->actor->name" :note="(string) $latestNote->note"><x-slot:time><x-time :at="$latestNote->created_at" /></x-slot:time></x-latest-note>
    @endif

    <section class="section">
        <h2>{{ __('requests.detail.sections.details') }}</h2>
        <x-details>
            <x-details.item :label="__('requests.detail.labels.number')">{{ $number }}</x-details.item>
            <x-details.item :label="__('requests.detail.labels.state')">{{ $state->label() }}</x-details.item>
            <x-details.item :label="__('requests.detail.labels.priority')">{{ $serviceRequest->priority->label() }}</x-details.item>
            <x-details.item :label="__('requests.detail.labels.category')">{{ $serviceRequest->category->label() }}</x-details.item>
            <x-details.item :label="__('requests.detail.labels.requester')">{{ $nameFor($requester) }}</x-details.item>
            <x-details.item :label="__('requests.detail.labels.assigned_agent')">{{ $holder !== null ? $nameFor($holder) : __('requests.detail.unassigned') }}</x-details.item>
            @if ($isAgent)
                <x-details.item class="details__item--wide" :label="__('requests.detail.labels.requester_email')">{{ $requester->email }}</x-details.item>
            @endif
            <x-details.item :label="__('requests.detail.labels.submitted')"><x-time :at="$serviceRequest->created_at" /></x-details.item>
            <x-details.item :label="__('requests.detail.labels.updated')"><x-time :at="$serviceRequest->updated_at" /></x-details.item>
            @if ($serviceRequest->assigned_at !== null)
                <x-details.item :label="__('requests.detail.labels.assigned')"><x-time :at="$serviceRequest->assigned_at" /></x-details.item>
            @endif
            @if ($serviceRequest->resolved_at !== null)
                <x-details.item :label="__('requests.detail.labels.resolved')"><x-time :at="$serviceRequest->resolved_at" /></x-details.item>
            @endif
            @if ($serviceRequest->closed_at !== null)
                <x-details.item :label="__('requests.detail.labels.closed')"><x-time :at="$serviceRequest->closed_at" /></x-details.item>
            @endif
        </x-details>
    </section>

    <section class="section">
        <h2>{{ __('requests.detail.sections.description') }}</h2>
        <p class="note-text">{{ $serviceRequest->description }}</p>
    </section>

    @if ($showActions)
        <x-request-actions :user="$user" :service-request="$serviceRequest" :actions="$actions" :page-rules="$pageRules" :confirm-rules="$confirmRules" :note-fields="$noteFields" />
    @endif

    <section class="section">
        <h2>{{ __('requests.detail.sections.history') }}</h2>
        <x-history :count="$history->count()">
            @foreach ($history as $entry)
                @php
                    $sentence = match ($entry->event) {
                        \App\Enums\HistoryEvent::Created => __('history.created', ['state' => $stateLabel($entry->to_state)]),
                        \App\Enums\HistoryEvent::StateChanged => __('history.state_changed', ['from' => $stateLabel($entry->from_state), 'to' => $stateLabel($entry->to_state)]),
                        \App\Enums\HistoryEvent::AssigneeChanged => $entry->from_agent_id === null
                            ? __('history.assigned_self')
                            : __('history.took_over', ['previous' => $entry->fromAgent?->name ?? '']),
                    };
                @endphp
                <x-history.item :actor="$entry->actor->name" :role="$entry->actor_role->label()" :note="$entry->note"><x-slot:time><x-time :at="$entry->created_at" /></x-slot:time>{{ $sentence }}</x-history.item>
            @endforeach
        </x-history>
    </section>
@endsection
