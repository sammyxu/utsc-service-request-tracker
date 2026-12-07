{{--
    S7 Confirm Steps, for a change into a final state (Close Request by the
    assigned agent, Confirm Resolution by the requester):
    GET /requests/{serviceRequest}/transitions/{state},
    Web\TransitionController@confirm. It renders only when the viewer may make
    this change now. The form posts to requests.transitions.store with
    to_state, expected_state, form_id "confirm-{state}" (so "confirm-closed")
    and the optional note (field id ":action-note", so "close-note"); its
    validation errors come back to this page.

    $user            App\Models\User: the signed-in user
    $serviceRequest  App\Models\ServiceRequest
    $rule            App\Lifecycle\TransitionRule: the rule this viewer would use
                     (its role and action pick the copy in lang/en/transitions.php,
                     confirm, with a fallback for any other key)
--}}
@php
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
    $detailUrl = route('requests.show', $serviceRequest);
@endphp
@extends('layouts.app', ['title' => $copy('title')])

@section('messages')
    <x-messages :anchors="['note' => $noteId, 'to_state' => $noteId, 'expected_state' => $noteId]" />
@endsection

@section('content')
    <x-back-link :href="$detailUrl">{{ __('requests.detail.back_to_request', ['number' => $serviceRequest->number]) }}</x-back-link>
    <x-eyebrow :items="[$serviceRequest->number, $serviceRequest->title]" />
    <x-confirm-step :heading="$copy('heading')" :action="route('requests.transitions.store', $serviceRequest)" :confirm-label="$copy('button')" :back-href="$detailUrl">
        <x-slot:body><p>{{ $copy('body') }}</p></x-slot:body>
        <input type="hidden" name="to_state" value="{{ $rule->to->value }}">
        <input type="hidden" name="expected_state" value="{{ $serviceRequest->state->value }}">
        <input type="hidden" name="form_id" value="{{ $formId }}">
        <x-field.textarea name="note" :id="$noteId" :form-id="$formId" :label="$copy('field')" :hint="$copy('hint')" />
    </x-confirm-step>
@endsection
