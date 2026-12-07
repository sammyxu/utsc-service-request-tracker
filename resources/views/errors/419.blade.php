{{-- 419 (S8): a stale CSRF token from a client that sends no Sec-Fetch-Site header. --}}
@extends('layouts.app', ['title' => __('app.error_pages.page_expired.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page code="419" :heading="__('app.error_pages.page_expired.heading')" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.page_expired.body') }}
    </x-error-page>
@endsection
