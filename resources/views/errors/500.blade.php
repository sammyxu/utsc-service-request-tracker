{{--
    500 (S8): always generic, whatever APP_DEBUG says (bootstrap/app.php sends
    every unexpected web exception here). The minimal layout makes no
    database, session or authentication calls; the Reference is the
    correlation ID from the log Context (or $reference when passed in). The
    exception's message is never printed. errors/5xx renders this page for
    any other 5xx but 503, so the eyebrow names $statusCode when passed in,
    else the HTTP exception's status code, else 500 (ErrorStatus::of, shared
    with errors/4xx).
--}}
@extends('layouts.minimal', ['title' => __('app.error_pages.server_error.title')])

@section('content')
    <x-error-page :code="\App\Support\ErrorStatus::of($statusCode ?? null, $exception ?? null, 500)" :heading="__('app.error_pages.server_error.heading')" link="home" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.server_error.body') }}
    </x-error-page>
@endsection
