{{-- Any other 4xx (S8), such as 401, 405 or 413: the status code comes from $statusCode when passed in, else from the exception. --}}
@php
    $statusCode = isset($statusCode) && is_numeric($statusCode)
        ? (int) $statusCode
        : (isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 400);
@endphp
@extends('layouts.app', ['title' => __('app.error_pages.other.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page :code="$statusCode" :heading="__('app.error_pages.other.heading')" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.other.body') }}
    </x-error-page>
@endsection
