{{--
    S2 My Requests (requesters) and S5 Request Queue (agents). For now only the
    signed-in header and the heading: M4 builds the list, its filters and
    pagination, and moves the page onto the shared layout and components.

    $user: the signed-in user
--}}
@php($heading = $user->role === App\Enums\Role::Agent ? 'Request Queue' : 'My Requests')
<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="/css/tokens.css">
</head>
<body>
    <a class="skip-link" href="#main">Skip to Main Content</a>

    <header class="site-header">
        <a class="site-header__name" href="{{ route('home') }}">{{ config('app.name') }}</a>
        <nav aria-label="Main">
            <ul>
                <li><a href="{{ route('requests.index') }}" aria-current="page">{{ $heading }}</a></li>
            </ul>
        </nav>
        <p class="site-header__user meta"><span>{{ $user->name }}</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span class="site-header__role">{{ $user->role->label() }}</span></p>
        <form class="site-header__sign-out" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button button--header" type="submit">Sign Out</button>
        </form>
    </header>

    <main id="main" tabindex="-1" class="page">
        <h1>{{ $heading }}</h1>
    </main>

    <footer class="site-footer">
        <p class="meta"><span>{{ config('app.name') }}</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span>All times are Eastern Time (Toronto)</span></p>
    </footer>
</body>
</html>
