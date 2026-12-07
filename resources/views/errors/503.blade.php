{{-- 503 (S8): maintenance mode (php artisan down), on the minimal layout, with no link. --}}
@extends('layouts.minimal', ['title' => __('app.error_pages.unavailable.title')])

@section('content')
    <x-error-page code="503" :heading="__('app.error_pages.unavailable.heading')" link="none" :reference="$reference ?? null">
        <x-slot:time><x-time :at="now()" /></x-slot:time>
        {{ __('app.error_pages.unavailable.body') }}
    </x-error-page>
@endsection
