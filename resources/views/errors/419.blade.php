{{-- 419 (S8): a stale CSRF token from a client that sends no Sec-Fetch-Site header. --}}
@extends('layouts.app', ['title' => 'Page Expired', 'showMessages' => false])

@section('content')
    <x-error-page code="419" heading="This Page Has Expired" :viewer="$viewer ?? null" :reference="$reference ?? null">
        Your last action was not saved because this page was out of date, for example after a long time without activity or after signing in or out in another tab. Go back, reload the page and try again.
    </x-error-page>
@endsection
