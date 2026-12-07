{{--
    The Actions section of the detail pages (S4, S6): only what this viewer may
    do now. Nothing here decides a permission: the changes are $actions'
    transitions (from Lifecycle::availableTo()), split by the page into
    :page-rules (made on this page) and :confirm-rules (into a final state, so
    they open a confirm step, S7), and Assign to Me and Take Over are $actions'
    assignToMe and takeOver. The server re-checks every submission.

    Agents (S6): Take Over with the other-agent notice; the shared form
    (form_id "change", hidden expected_state, one Note) with a button per
    change, the primary first and the rest in rule order; the confirm-step
    triggers; Assign to Me below a divider (a PUT that posts only form_id
    "assign-to-me", DP-08); on a final request, the final-state notice.
    Below 40rem the agent's buttons go full width (S6). Requesters (S4): the
    confirm-step triggers (Confirm Resolution is primary), then one form per
    change made here (form_id the action key), such as Reopen Request; their
    buttons keep the same row at every width. The confirm-step triggers are
    GET forms, so they carry no CSRF token, which would only leak into the URL.

    Each trigger's data-confirm-dialog names its dialog (":form_id-dialog").
    The dialogs (<x-confirm-dialog>, inert templates) and confirm-dialog.js
    go onto the layout's "dialogs" stack, outside <main>, only when a trigger
    is on the page; the script upgrades each trigger to its dialog, and
    without it the trigger opens the confirm page (S7).

    :note-fields maps each form_id on the page to its note field's id
    ("change" => "note", "reopen" => "reopen-note"), as the page's message
    block and unsaved note read it.
--}}
@props(['user', 'serviceRequest', 'actions', 'pageRules' => [], 'confirmRules' => [], 'noteFields' => []])
@php
    $isAgent = $user->role === \App\Enums\Role::Agent;

    // The primary button, by role and action key: Start Work, Resolve Request or
    // Resume Work for the assigned agent (S6), Confirm Resolution for the requester
    // (S4). Every other change is secondary, and Take Over is primary.
    $primary = ['agent' => ['start', 'resolve', 'resume'], 'requester' => ['close']];
    $isPrimary = fn ($rule): bool => in_array($rule->action, $primary[$rule->role->value] ?? [], true);
    $variant = fn ($rule): string => $isPrimary($rule) ? 'primary' : 'secondary';

    // Screen order (S6): the primary first, then the others in rule order, so
    // Resolve Request comes before Put on Hold.
    $ordered = [
        ...array_filter($pageRules, $isPrimary),
        ...array_filter($pageRules, fn ($rule): bool => ! $isPrimary($rule)),
    ];

    // The shared note's hint lists the note-required changes it serves, in rule order.
    $required = array_map(fn ($rule): string => $rule->label, array_values(array_filter($pageRules, fn ($rule): bool => $rule->noteRequired)));
    $noteHint = $required === []
        ? __('transitions.note.hint')
        : __('transitions.note.hint_required', ['labels' => implode(' | ', $required)]);

    // The hint under a change that also assigns the request to the agent (rule 1 on
    // an unassigned request), keyed by action key.
    $assignsHint = fn ($rule): string => (string) __(trans()->has('transitions.hints.assigns.'.$rule->action)
        ? 'transitions.hints.assigns.'.$rule->action
        : 'transitions.hints.assigns.fallback', ['label' => $rule->label]);

    // The hint beside a confirm-step trigger, keyed by role and action key.
    $confirmHint = fn ($rule): string => (string) __(trans()->has('transitions.hints.confirm.'.$rule->role->value.'.'.$rule->action)
        ? 'transitions.hints.confirm.'.$rule->role->value.'.'.$rule->action
        : 'transitions.hints.confirm.fallback', ['label' => $rule->label]);

    // A requester form's label and hint, keyed by action key.
    $formCopy = function ($rule, string $element): string {
        $key = 'transitions.form.'.$rule->action.'.'.$element;

        if (! trans()->has($key)) {
            $key = 'transitions.form.fallback.'.($element === 'hint' && $rule->noteRequired ? 'hint_required' : $element);
        }

        return (string) __($key);
    };

    $expectedState = $serviceRequest->state->value;

    // The dialog a confirm-step trigger opens with JavaScript, named after the
    // confirm step's form_id (S7).
    $dialogId = fn ($rule): string => 'confirm-'.$rule->to->value.'-dialog';
    $takeOver = $isAgent && $actions->takeOver;
@endphp
<section {{ $attributes->class(['section', 'request-actions']) }}>
    <h2>{{ __('requests.detail.sections.actions') }}</h2>

    @if ($isAgent)
        @if ($actions->takeOver)
            <p>{{ __('actions.other_agent_notice') }}</p>
            <div class="button-group button-group--stack-narrow">
                <form method="GET" action="{{ route('requests.assignee.confirm', $serviceRequest) }}" data-confirm-dialog="take-over-dialog">
                    <x-button>{{ __('actions.take_over') }}</x-button>
                </form>
            </div>
        @endif

        @if ($ordered !== [])
            <form method="POST" action="{{ route('requests.transitions.store', $serviceRequest) }}">
                <x-csrf />
                <input type="hidden" name="expected_state" value="{{ $expectedState }}">
                <input type="hidden" name="form_id" value="change">
                <x-field.textarea name="note" :id="$noteFields['change'] ?? 'note'" form-id="change" :label="__('transitions.note.label')" :hint="$noteHint" />
                <div class="button-group button-group--stack-narrow">
                    @foreach ($ordered as $rule)
                        <x-button :variant="$variant($rule)" name="to_state" :value="$rule->to->value" :aria-describedby="$rule->assignsActor($serviceRequest) ? $rule->action.'-hint' : null">{{ $rule->label }}</x-button>
                    @endforeach
                    @foreach ($ordered as $rule)
                        @if ($rule->assignsActor($serviceRequest))
                            <p class="action-hint" id="{{ $rule->action }}-hint">{{ $assignsHint($rule) }}</p>
                        @endif
                    @endforeach
                </div>
            </form>
        @endif

        @foreach ($confirmRules as $rule)
            <p class="action-hint" id="confirm-{{ $rule->to->value }}-hint">{{ $confirmHint($rule) }}</p>
            <div class="button-group button-group--stack-narrow">
                <form method="GET" action="{{ route('requests.transitions.confirm', [$serviceRequest, $rule->to]) }}" data-confirm-dialog="{{ $dialogId($rule) }}">
                    <x-button :variant="$variant($rule)" aria-describedby="confirm-{{ $rule->to->value }}-hint">{{ $rule->label }}</x-button>
                </form>
            </div>
        @endforeach

        @if ($actions->assignToMe)
            @if ($actions->takeOver || $ordered !== [] || $confirmRules !== [])
                <hr class="divider">
            @endif
            <form method="POST" action="{{ route('requests.assignee.update', $serviceRequest) }}">
                <x-csrf />
                @method('PUT')
                <input type="hidden" name="form_id" value="assign-to-me">
                <div class="button-group button-group--stack-narrow">
                    <x-button variant="secondary" :context="$serviceRequest->number" aria-describedby="assign-to-me-hint">{{ __('actions.assign_to_me') }}</x-button>
                    <p class="action-hint" id="assign-to-me-hint">{{ __('actions.assign_to_me_hint') }}</p>
                </div>
            </form>
        @endif

        @if (! $actions->any() && $serviceRequest->state->isFinal())
            <p>{{ __('actions.final_notice') }}</p>
        @endif
    @else
        @foreach ($confirmRules as $rule)
            <div class="button-group">
                <form method="GET" action="{{ route('requests.transitions.confirm', [$serviceRequest, $rule->to]) }}" data-confirm-dialog="{{ $dialogId($rule) }}">
                    <x-button :variant="$variant($rule)" aria-describedby="confirm-{{ $rule->to->value }}-hint">{{ $rule->label }}</x-button>
                </form>
                <p class="action-hint" id="confirm-{{ $rule->to->value }}-hint">{{ $confirmHint($rule) }}</p>
            </div>
        @endforeach

        @foreach ($pageRules as $rule)
            <form method="POST" action="{{ route('requests.transitions.store', $serviceRequest) }}">
                <x-csrf />
                <input type="hidden" name="expected_state" value="{{ $expectedState }}">
                <input type="hidden" name="form_id" value="{{ $rule->action }}">
                <x-field.textarea name="note" :id="$noteFields[$rule->action] ?? $rule->action.'-note'" :form-id="$rule->action" :label="$formCopy($rule, 'label')" :hint="$formCopy($rule, 'hint')" />
                <div class="button-group">
                    <x-button :variant="$variant($rule)" name="to_state" :value="$rule->to->value">{{ $rule->label }}</x-button>
                </div>
            </form>
        @endforeach
    @endif
</section>
@if ($takeOver || $confirmRules !== [])
    @push('dialogs')
        @if ($takeOver)
            <x-confirm-dialog id="take-over-dialog" :service-request="$serviceRequest" :assigned-agent="$serviceRequest->assignedAgent" />
        @endif
        @foreach ($confirmRules as $rule)
            <x-confirm-dialog :id="$dialogId($rule)" :service-request="$serviceRequest" :rule="$rule" />
        @endforeach
        <script type="module" src="{{ asset('js/confirm-dialog.js') }}"></script>
    @endpush
@endif
