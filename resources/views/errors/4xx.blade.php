{{-- Any other 4xx (S8), such as 405 or 413: the status code comes from $statusCode when passed in, else from the exception. --}}
@php
    $statusCode = isset($statusCode) && is_numeric($statusCode)
        ? (int) $statusCode
        : (isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 400);
@endphp
@extends('layouts.app', ['title' => 'Request Not Completed', 'showMessages' => false])

@section('content')
    <x-error-page :code="$statusCode" heading="We Could Not Complete That Action" :viewer="$viewer ?? null" :reference="$reference ?? null">
        Go back and try again. If it keeps happening, contact IT support and quote the reference below.
    </x-error-page>
@endsection
