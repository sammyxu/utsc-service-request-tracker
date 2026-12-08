{{--
    The U of T Blue header band. Signed out (no :viewer): the product name
    only. Signed in: the role's navigation and the user block ":name | :role"
    with Sign Out. Nav items, and Sign Out, render only once their routes
    exist. :navCurrent names the nav item the page belongs to (a route name)
    and :navCurrentIsPage says whether this page is that item (aria-current)
    or a page below it, such as a detail or confirm page (the bar only).
--}}
@php
    $role = $viewer['role'] ?? null;
    $candidates = match ($role) {
        'requester' => ['requests.index' => __('app.nav.my_requests'), 'requests.create' => __('app.nav.new_request')],
        'agent' => ['requests.index' => __('app.nav.request_queue')],
        default => [],
    };
    $navItems = [];

    foreach ($candidates as $routeName => $navLabel) {
        if (\Illuminate\Support\Facades\Route::has($routeName)) {
            $navItems[] = [
                'href' => route($routeName),
                'label' => $navLabel,
                'current' => $navCurrent === $routeName,
            ];
        }
    }

    $home = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $signOut = $viewer !== null && \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : null;
@endphp
<header class="site-header">
    @if ($showEnvironmentBanner)
        <x-environment-banner />
    @endif
    <div class="container site-header__inner">
        <a class="site-header__name" href="{{ $home }}">{{ $appName }}</a>
        @if ($viewer !== null)
            @if ($navItems !== [])
                <nav class="site-nav" aria-label="{{ __('app.nav.label') }}">
                    <ul>
                        @foreach ($navItems as $item)
                            <li><a href="{{ $item['href'] }}" @class(['is-current' => $item['current'] && ! $navCurrentIsPage]) @if ($item['current'] && $navCurrentIsPage) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            <div class="site-header__user">
                <p class="site-header__who"><span>{{ $viewer['name'] }}</span><x-meta.sep /><span class="site-header__role">{{ $viewer['role_label'] }}</span></p>
                @if ($signOut !== null)
                    <form class="site-header__sign-out-form" method="POST" action="{{ $signOut }}">
                        <x-csrf />
                        <button type="submit" class="site-header__sign-out">{{ __('app.sign_out') }}</button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</header>
