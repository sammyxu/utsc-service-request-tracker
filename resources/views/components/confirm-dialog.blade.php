{{--
    A confirm step (S7) as a modal dialog, for public/js/confirm-dialog.js: a
    <template id=":id-template"> holding <dialog id=":id">, named by its H2,
    with the same heading, body, form, fields and copy as the confirm page
    the trigger opens without JavaScript. The template keeps it inert: no
    browser renders it, and only the script clones it (importNode) and opens
    it with showModal(). request-actions renders it with the trigger whose
    data-confirm-dialog is :id, on the layout's "dialogs" stack after <main>.

    With :rule, the change into a final state (Close Request, Confirm
    Resolution), as service-requests/confirm-transition renders it; otherwise
    Take Over from :assigned-agent, as service-requests/confirm-take-over
    renders it. Its form posts the same fields (form_id "confirm-{state}" or
    "take-over"), so its validation errors return to the confirm page.

    $id              string: the dialog's id, ":form_id-dialog"
    $serviceRequest  App\Models\ServiceRequest
    $rule            ?App\Lifecycle\TransitionRule: the rule this viewer would use
    $assignedAgent   ?App\Models\User: the agent who holds it now (Take Over)
--}}
@props(['id', 'serviceRequest', 'rule' => null, 'assignedAgent' => null])
@php
    if ($rule !== null) {
        // The copy keys and fallbacks of service-requests/confirm-transition.
        $replace = ['number' => $serviceRequest->number, 'label' => $rule->label, 'state' => $rule->to->label()];
        $copy = function (string $element) use ($rule, $replace): string {
            $key = 'transitions.confirm.'.$rule->role->value.'.'.$rule->action.'.'.$element;

            if (! trans()->has($key)) {
                $key = 'transitions.confirm.fallback.'.$element.($element === 'hint' ? '.'.$rule->role->value : '');
            }

            return (string) __($key, $replace);
        };
        $formId = 'confirm-'.$rule->to->value;
        $noteId = $rule->action.'-note';
        $action = route('requests.transitions.store', $serviceRequest);
        $method = 'POST';
        $hidden = ['to_state' => $rule->to->value, 'expected_state' => $serviceRequest->state->value, 'form_id' => $formId];
    } else {
        // The copy of service-requests/confirm-take-over.
        $replace = ['number' => $serviceRequest->number, 'agent' => $assignedAgent?->name ?? ''];
        $copy = fn (string $element): string => (string) __('actions.take_over_step.'.$element, $replace);
        $formId = 'take-over';
        $noteId = 'take-over-note';
        $action = route('requests.assignee.update', $serviceRequest);
        $method = 'PUT';
        $hidden = ['take_over_from' => (string) $assignedAgent?->id, 'form_id' => $formId];
    }
@endphp
<template id="{{ $id }}-template">
    <dialog class="dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
        <x-confirm-step :dialog="$id" :heading="$copy('heading')" :action="$action" :method="$method" :confirm-label="$copy('button')">
            <x-slot:body><p>{{ $copy('body') }}</p></x-slot:body>
            @foreach ($hidden as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <x-field.textarea name="note" :id="$noteId" :form-id="$formId" :label="$copy('field')" :hint="$copy('hint')" />
        </x-confirm-step>
    </dialog>
</template>
