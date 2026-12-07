{{--
    The shared layout for every page except Sign In, 500 and 503.

    @extends('layouts.app', ['title' => 'My Requests', 'width' => 'queue'])
    @section('content') ... @endsection

    Variables, all optional and all simple values passed in (by the view, or
    by a view composer); the layout makes no database or authentication
    calls of its own:
    - title: the {Page} part of "{Page} | Campus IT Service Request Tracker";
      "Error: " is prefixed while $errors holds any error.
    - width: queue (72rem) | detail (52rem) | form (40rem, the default) |
      sign-in (28rem).
    - viewer: null for guests, or ['name' => 'Riley Requester', 'role' =>
      'requester' or 'agent', 'role_label' => 'Requester']. Signed in, the
      header shows the role's navigation and the user block, and the page
      gets the CSRF meta tag, session-timeout.js and the time-out dialog.
    - navCurrent: the route name of the nav item this page belongs to, and
      navCurrentIsPage: false on pages below it (detail and confirm pages
      keep the parent's bar without aria-current). Both default from the
      current route name; navCurrent false marks no item (the error pages,
      which belong to no item, so a 404 reads the same on every URL).
    - showEnvironmentBanner: true to show the environment banner (local only,
      when demo features are on).
    - showMessages: false to leave out the message block (error pages).
    The message block is @section('messages') when the page defines it,
    otherwise <x-messages />. The "dialogs" stack, after the footer, holds
    what components push there: the confirm-step dialog templates and
    confirm-dialog.js, on detail pages with a confirm-step trigger (S7).
--}}
@php
    $appName = (string) config('app.name');
    $title = isset($title) && is_string($title) ? trim($title) : '';
    $hasErrors = isset($errors) && ($errors instanceof \Illuminate\Support\ViewErrorBag || $errors instanceof \Illuminate\Support\MessageBag) && $errors->any();
    $pageTitle = $title === '' ? $appName : __($hasErrors ? 'app.page_title_with_errors' : 'app.page_title', ['page' => $title, 'app' => $appName]);
    $width = in_array($width ?? null, ['queue', 'detail', 'form', 'sign-in'], true) ? $width : 'form';
    $viewer = isset($viewer) && is_array($viewer) && is_string($viewer['name'] ?? null) && trim($viewer['name']) !== ''
        ? [
            'name' => $viewer['name'],
            'role' => is_string($viewer['role'] ?? null) ? $viewer['role'] : '',
            'role_label' => is_string($viewer['role_label'] ?? null) ? $viewer['role_label'] : '',
        ]
        : null;
    $routeName = (string) \Illuminate\Support\Facades\Route::currentRouteName();
    $derivedNav = match ($routeName) {
        'requests.index' => ['requests.index', true],
        'requests.create' => ['requests.create', true],
        'requests.show', 'requests.transitions.confirm', 'requests.assignee.confirm' => ['requests.index', false],
        default => [null, true],
    };
    $navCurrent = match (true) {
        isset($navCurrent) && is_string($navCurrent) => $navCurrent,
        isset($navCurrent) && $navCurrent === false => null,
        default => $derivedNav[0],
    };
    $navCurrentIsPage = isset($navCurrentIsPage) ? (bool) $navCurrentIsPage : $derivedNav[1];
    $showEnvironmentBanner = (bool) ($showEnvironmentBanner ?? false);
    $showMessages = (bool) ($showMessages ?? true);
@endphp
<!DOCTYPE html>
<html lang="en-CA">
<head>
    @include('layouts.partials.head', ['pageTitle' => $pageTitle])
    @if ($viewer !== null)
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script type="module" src="{{ asset('js/session-timeout.js') }}"></script>
    @endif
</head>
<body>
    <a class="skip-link" href="#main">{{ __('app.skip_link') }}</a>
    @include('layouts.partials.header', [
        'appName' => $appName,
        'viewer' => $viewer,
        'navCurrent' => $navCurrent,
        'navCurrentIsPage' => $navCurrentIsPage,
        'showEnvironmentBanner' => $showEnvironmentBanner,
    ])
    <div class="page container">
        <main id="main" tabindex="-1" class="main main--{{ $width }}">
            @if ($showMessages)
                @hasSection('messages')
                    @yield('messages')
                @else
                    <x-messages />
                @endif
            @endif
            @yield('content')
        </main>
    </div>
    @include('layouts.partials.footer', ['appName' => $appName])
    @stack('dialogs')
    @if ($viewer !== null)
        <x-session-timeout />
    @endif
</body>
</html>
