{{--
    S7 Confirm Steps, the page: GET /requests/{serviceRequest}/transitions/{state}
    (Web\TransitionController@confirm: Close Request by the assigned agent,
    Confirm Resolution by the requester) and GET
    /requests/{serviceRequest}/assignee/take-over (Web\AssigneeController@confirm,
    behind can:assign). Each renders only while its change applies now. The
    step's title, copy, form, fields and ids come from its
    App\Support\ConfirmStep, which the detail page's dialog for the same step
    renders too; validation errors come back to this page (form_id), and the
    error summary links every field the form posts to its note field.

    $serviceRequest  App\Models\ServiceRequest
    $step            App\Support\ConfirmStep
--}}
@extends('layouts.app', ['title' => $step->title])

@section('messages')
    <x-messages :anchors="$step->anchors()" />
@endsection

@section('content')
    <x-back-link :href="$step->detailUrl">{{ __('requests.detail.back_to_request', ['number' => $serviceRequest->number]) }}</x-back-link>
    <x-eyebrow :items="[$serviceRequest->number, $serviceRequest->title]" />
    <x-confirm-step :step="$step" />
@endsection
