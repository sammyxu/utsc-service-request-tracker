{{--
    429 (S8): the wait comes from $retryAfter when passed in, else from the
    exception's Retry-After header, pluralized with trans_choice; without
    either it says "Wait a minute". Sign-in throttling never shows this page.
--}}
@php
    $retryAfter = $retryAfter ?? (isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? null) : null);
    $seconds = is_numeric($retryAfter) ? max(1, (int) $retryAfter) : null;
    $wait = $seconds === null
        ? 'Wait a minute, then try again.'
        : trans_choice('Wait :seconds second, then try again.|Wait :seconds seconds, then try again.', $seconds, ['seconds' => $seconds]);
@endphp
@extends('layouts.app', ['title' => 'Too Many Attempts', 'showMessages' => false])

@section('content')
    <x-error-page code="429" heading="Too Many Attempts" link="home" :viewer="$viewer ?? null" :reference="$reference ?? null">
        You have tried this too many times in a short period. {{ $wait }}
    </x-error-page>
@endsection
