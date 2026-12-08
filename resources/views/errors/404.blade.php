{{-- 404 (S8): the same page for a missing id, a non-numeric id, an unknown URL and another requester's request (D-16). --}}
@extends('layouts.app', ['title' => __('app.error_pages.not_found.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page code="404" :heading="__('app.error_pages.not_found.heading')" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.not_found.body') }}
    </x-error-page>
@endsection
