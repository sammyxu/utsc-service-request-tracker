{{--
    The minimal layout: Sign In, 500 and 503. The product name only (no
    navigation, no user block, no CSRF meta tag, no time-out dialog), and no
    database, session or authentication calls, so it renders even when
    those are what failed.

    @extends('layouts.minimal', ['title' => 'Sign In', 'width' => 'sign-in'])
    @section('messages') <x-messages /> @endsection
    @section('content') ... @endsection

    Variables: title, width and showEnvironmentBanner as in layouts.app. The
    message block is only what the page puts in @section('messages'), so a
    500 or 503 page never reads the session.
--}}
@php
    $appName = (string) config('app.name');
    $title = isset($title) && is_string($title) ? trim($title) : '';
    $hasErrors = isset($errors) && ($errors instanceof \Illuminate\Support\ViewErrorBag || $errors instanceof \Illuminate\Support\MessageBag) && $errors->any();
    $pageTitle = $title === '' ? $appName : __($hasErrors ? 'app.page_title_with_errors' : 'app.page_title', ['page' => $title, 'app' => $appName]);
    $width = in_array($width ?? null, ['queue', 'detail', 'form', 'sign-in'], true) ? $width : 'form';
    $showEnvironmentBanner = (bool) ($showEnvironmentBanner ?? false);
@endphp
<!DOCTYPE html>
<html lang="en-CA">
<head>
    @include('layouts.partials.head', ['pageTitle' => $pageTitle])
</head>
<body>
    <a class="skip-link" href="#main">{{ __('app.skip_link') }}</a>
    @include('layouts.partials.header', [
        'appName' => $appName,
        'viewer' => null,
        'navCurrent' => null,
        'navCurrentIsPage' => true,
        'showEnvironmentBanner' => $showEnvironmentBanner,
    ])
    <div class="page container">
        <main id="main" tabindex="-1" class="main main--{{ $width }}">
            @yield('messages')
            @yield('content')
        </main>
    </div>
    @include('layouts.partials.footer', ['appName' => $appName])
</body>
</html>
