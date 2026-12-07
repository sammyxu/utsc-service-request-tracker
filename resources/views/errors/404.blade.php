{{-- 404 (S8): the same page for a missing id, a non-numeric id, an unknown URL and another requester's request (D-16). --}}
@extends('layouts.app', ['title' => 'Page Not Found', 'showMessages' => false])

@section('content')
    <x-error-page code="404" heading="Page Not Found" :viewer="$viewer ?? null" :reference="$reference ?? null">
        We could not find that page. Check the address, or use the link below to continue.
    </x-error-page>
@endsection
