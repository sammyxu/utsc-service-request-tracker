{{-- 503 (S8): maintenance mode (php artisan down), on the minimal layout, with no link. --}}
@extends('layouts.minimal', ['title' => 'Temporarily Unavailable'])

@section('content')
    <x-error-page code="503" heading="The Tracker Is Temporarily Unavailable" link="none" :reference="$reference ?? null">
        It is being updated. Try again in a few minutes.
    </x-error-page>
@endsection
