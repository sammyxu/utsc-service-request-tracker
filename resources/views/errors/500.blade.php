{{--
    500 (S8): always generic, whatever APP_DEBUG says. The minimal layout
    makes no database, session or authentication calls; the Reference is the
    correlation ID from the log Context (or $reference when passed in). The
    exception's message is never printed.
--}}
@extends('layouts.minimal', ['title' => 'Something Went Wrong'])

@section('content')
    <x-error-page code="500" heading="Something Went Wrong" link="home" :reference="$reference ?? null">
        An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below.
    </x-error-page>
@endsection
