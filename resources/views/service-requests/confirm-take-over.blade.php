{{--
    S7 Confirm Steps, Take Over: GET /requests/{serviceRequest}/assignee/take-over,
    Web\AssigneeController@confirm, behind can:assign (requesters get the 403
    page). It renders only while another agent holds the request and it is not
    final. The form posts PUT to requests.assignee.update with take_over_from
    (the agent who holds it now, so a takeover confirmed on a stale page never
    takes it from someone new), form_id "take-over" and the optional note
    (field id "take-over-note"); its validation errors come back to this page.

    $user            App\Models\User: the signed-in agent
    $serviceRequest  App\Models\ServiceRequest
    $assignedAgent   App\Models\User: the agent who holds it now
--}}
@php
    $replace = ['number' => $serviceRequest->number, 'agent' => $assignedAgent->name];
    $detailUrl = route('requests.show', $serviceRequest);
@endphp
@extends('layouts.app', ['title' => __('actions.take_over_step.title', $replace)])

@section('messages')
    <x-messages :anchors="['note' => 'take-over-note', 'take_over_from' => 'take-over-note']" />
@endsection

@section('content')
    <x-back-link :href="$detailUrl">{{ __('requests.detail.back_to_request', ['number' => $serviceRequest->number]) }}</x-back-link>
    <x-eyebrow :items="[$serviceRequest->number, $serviceRequest->title]" />
    <x-confirm-step :heading="__('actions.take_over_step.heading')" :action="route('requests.assignee.update', $serviceRequest)" method="PUT" :confirm-label="__('actions.take_over_step.button')" :back-href="$detailUrl">
        <x-slot:body><p>{{ __('actions.take_over_step.body', $replace) }}</p></x-slot:body>
        <input type="hidden" name="take_over_from" value="{{ $assignedAgent->id }}">
        <input type="hidden" name="form_id" value="take-over">
        <x-field.textarea name="note" id="take-over-note" form-id="take-over" :label="__('actions.take_over_step.field')" :hint="__('actions.take_over_step.hint')" />
    </x-confirm-step>
@endsection
