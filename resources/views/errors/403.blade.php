{{--
    403 (S8): the body starts with the policy's denial message, passed in as
    $reason or carried by the exception. With no message, or Laravel's
    default "This action is unauthorized.", it falls back to the generic
    reason.
--}}
@php
    $reason = isset($reason) && is_string($reason) ? $reason : (isset($exception) ? (string) $exception->getMessage() : '');
    $reason = trim($reason);

    if ($reason === '' || $reason === 'This action is unauthorized.') {
        $reason = 'Your account does not have permission to do this.';
    }
@endphp
@extends('layouts.app', ['title' => 'Access Denied', 'showMessages' => false])

@section('content')
    <x-error-page code="403" heading="You Do Not Have Access to This Page" :viewer="$viewer ?? null" :reference="$reference ?? null">
        {{ $reason }} If you think this is a mistake, contact IT support and quote the reference below.
    </x-error-page>
@endsection
