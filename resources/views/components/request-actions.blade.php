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
    "assign-to-me", DP-08). The page renders this section only when the
    viewer has an action, so never on a request in a final state, whose
    status line says that no further changes can be made (DP-09).
    Below 40rem the agent's buttons go full width (S6). Requesters (S4): the
    confirm-step triggers (Confirm Resolution is primary), then one form per
    change made here (form_id the action key), such as Reopen Request; their
    buttons keep the same row at every width.

    Each confirm step is an App\Support\ConfirmStep, built once here: its
    trigger (<x-confirm-trigger>, a GET form to its confirm page, with the
    step's hint beside it) and its dialog (<x-confirm-dialog>, an inert
    template). The dialogs and confirm-dialog.js go onto the layout's
    "dialogs" stack, outside <main>, only when a trigger is on the page; the
    script opens each trigger's dialog, and without it the trigger opens the
    confirm page (S7).

    :note-fields maps each form_id on the page to its note field's id
    ("change" => "note", "reopen" => "reopen-note"): the page builds it once,
    and these forms, the page's message block and its unsaved note all read
    it. Every form_id and id here comes from App\Support\ElementIds, or from
    the step for a confirm step.
--}}
@props(['user', 'serviceRequest', 'actions', 'noteFields', 'pageRules' => [], 'confirmRules' => []])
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
    // an unassigned request), keyed by action key, and its id, which describes the
    // change's button; null for a change that assigns nobody.
    $assignsHintId = fn ($rule): ?string => $rule->assignsActor($serviceRequest) ? \App\Support\ElementIds::hint($rule->action) : null;
    $assignsHint = fn ($rule): string => (string) __(trans()->has('transitions.hints.assigns.'.$rule->action)
        ? 'transitions.hints.assigns.'.$rule->action
        : 'transitions.hints.assigns.fallback', ['label' => $rule->label]);

    // A requester form's label and hint, keyed by action key.
    $formCopy = function ($rule, string $element): string {
        $key = 'transitions.form.'.$rule->action.'.'.$element;

        if (! trans()->has($key)) {
            $key = 'transitions.form.fallback.'.($element === 'hint' && $rule->noteRequired ? 'hint_required' : $element);
        }

        return (string) __($key);
    };

    $expectedState = $serviceRequest->state->value;
    $sharedForm = \App\Support\ElementIds::SHARED_FORM;
    $assignToMe = \App\Support\ElementIds::ASSIGN_TO_ME;
    $assignToMeHintId = \App\Support\ElementIds::hint($assignToMe);

    // The confirm steps this page opens (S7), each built once: one per change into
    // a final state, with its trigger's button style, and Take Over while another
    // agent holds the request. Each is a trigger here and a dialog on the layout's
    // "dialogs" stack.
    $confirmTriggers = array_map(fn ($rule): array => [
        'step' => \App\Support\ConfirmStep::transition($serviceRequest, $rule),
        'variant' => $variant($rule),
    ], $confirmRules);
    $takeOver = \App\Support\ConfirmStep::takeOverFor($serviceRequest, $actions);
    $dialogSteps = [...($takeOver !== null ? [$takeOver] : []), ...array_column($confirmTriggers, 'step')];
@endphp
<section {{ $attributes->class(['section', 'request-actions']) }}>
    <h2>{{ __('requests.detail.sections.actions') }}</h2>

    @if ($isAgent)
        @if ($takeOver !== null)
            <p>{{ __('actions.other_agent_notice') }}</p>
            <div class="button-group button-group--stack-narrow">
                <x-confirm-trigger :step="$takeOver" />
            </div>
        @endif

        @if ($ordered !== [])
            <form method="POST" action="{{ route('requests.transitions.store', $serviceRequest) }}">
                <x-csrf />
                <input type="hidden" name="expected_state" value="{{ $expectedState }}">
                <input type="hidden" name="form_id" value="{{ $sharedForm }}">
                <x-field.textarea name="note" :id="$noteFields[$sharedForm]" :form-id="$sharedForm" :label="__('transitions.note.label')" :hint="$noteHint" />
                <div class="button-group button-group--stack-narrow">
                    @foreach ($ordered as $rule)
                        <x-button :variant="$variant($rule)" name="to_state" :value="$rule->to->value" :aria-describedby="$assignsHintId($rule)">{{ $rule->label }}</x-button>
                    @endforeach
                    @foreach ($ordered as $rule)
                        @if ($assignsHintId($rule) !== null)
                            <p class="action-hint" id="{{ $assignsHintId($rule) }}">{{ $assignsHint($rule) }}</p>
                        @endif
                    @endforeach
                </div>
            </form>
        @endif

        @foreach ($confirmTriggers as $trigger)
            <p class="action-hint" id="{{ $trigger['step']->hintId() }}">{{ $trigger['step']->triggerHint }}</p>
            <div class="button-group button-group--stack-narrow">
                <x-confirm-trigger :step="$trigger['step']" :variant="$trigger['variant']" />
            </div>
        @endforeach

        @if ($actions->assignToMe)
            @if ($actions->takeOver || $ordered !== [] || $confirmRules !== [])
                <hr class="divider">
            @endif
            <form method="POST" action="{{ route('requests.assignee.update', $serviceRequest) }}">
                <x-csrf />
                @method('PUT')
                <input type="hidden" name="form_id" value="{{ $assignToMe }}">
                <div class="button-group button-group--stack-narrow">
                    <x-button variant="secondary" :context="$serviceRequest->number" :aria-describedby="$assignToMeHintId">{{ __('actions.assign_to_me') }}</x-button>
                    <p class="action-hint" id="{{ $assignToMeHintId }}">{{ __('actions.assign_to_me_hint') }}</p>
                </div>
            </form>
        @endif
    @else
        @foreach ($confirmTriggers as $trigger)
            <div class="button-group">
                <x-confirm-trigger :step="$trigger['step']" :variant="$trigger['variant']" />
                <p class="action-hint" id="{{ $trigger['step']->hintId() }}">{{ $trigger['step']->triggerHint }}</p>
            </div>
        @endforeach

        @foreach ($pageRules as $rule)
            <form method="POST" action="{{ route('requests.transitions.store', $serviceRequest) }}">
                <x-csrf />
                <input type="hidden" name="expected_state" value="{{ $expectedState }}">
                <input type="hidden" name="form_id" value="{{ $rule->action }}">
                <x-field.textarea name="note" :id="$noteFields[$rule->action]" :form-id="$rule->action" :label="$formCopy($rule, 'label')" :hint="$formCopy($rule, 'hint')" />
                <div class="button-group">
                    <x-button :variant="$variant($rule)" name="to_state" :value="$rule->to->value">{{ $rule->label }}</x-button>
                </div>
            </form>
        @endforeach
    @endif
</section>
@if ($dialogSteps !== [])
    @push('dialogs')
        @foreach ($dialogSteps as $step)
            <x-confirm-dialog :step="$step" />
        @endforeach
        <script type="module" src="{{ asset('js/confirm-dialog.js') }}"></script>
    @endpush
@endif
