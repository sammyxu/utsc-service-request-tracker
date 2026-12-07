{{--
    403 (S8): the body starts with the policy's denial message, passed in as
    $reason or carried by the exception (Laravel turns the policy's
    AuthorizationException into an AccessDeniedHttpException with the same
    message). With no message, or Laravel's default "This action is
    unauthorized.", it falls back to errors.forbidden.
--}}
@php
    $reason = isset($reason) && is_string($reason) ? $reason : (isset($exception) ? (string) $exception->getMessage() : '');
    $reason = trim($reason);

    if ($reason === '' || $reason === 'This action is unauthorized.') {
        $reason = (string) __('errors.forbidden');
    }
@endphp
@extends('layouts.app', ['title' => __('app.error_pages.forbidden.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page code="403" :heading="__('app.error_pages.forbidden.heading')" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.forbidden.body', ['reason' => $reason]) }}
    </x-error-page>
@endsection
