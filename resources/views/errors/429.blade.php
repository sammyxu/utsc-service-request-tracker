{{--
    429 (S8): the wait comes from $retryAfter when passed in, else from the
    exception's Retry-After header, pluralized with trans_choice; without
    either it says "Wait a minute". Sign-in throttling never shows this page.
--}}
@php
    $retryAfter = $retryAfter ?? (isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? null) : null);
    $seconds = is_numeric($retryAfter) ? max(1, (int) $retryAfter) : null;
    $wait = $seconds === null
        ? __('app.error_pages.too_many_attempts.wait_unknown')
        : trans_choice('app.error_pages.too_many_attempts.wait', $seconds, ['seconds' => (string) $seconds]);
@endphp
@extends('layouts.app', ['title' => __('app.error_pages.too_many_attempts.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page code="429" :heading="__('app.error_pages.too_many_attempts.heading')" link="home" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.too_many_attempts.body', ['wait' => $wait]) }}
    </x-error-page>
@endsection
