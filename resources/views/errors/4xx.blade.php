{{-- Any other 4xx (S8), such as 401, 405 or 413: the eyebrow names $statusCode when passed in, else the exception's status code (ErrorStatus::of, shared with errors/500). --}}
@extends('layouts.app', ['title' => __('app.error_pages.other.title'), 'showMessages' => false, 'navCurrent' => false])

@section('content')
    <x-error-page :code="\App\Support\ErrorStatus::of($statusCode ?? null, $exception ?? null, 400)" :heading="__('app.error_pages.other.heading')" :viewer="$viewer ?? null" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.other.body') }}
    </x-error-page>
@endsection
