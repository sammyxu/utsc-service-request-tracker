{{--
    S1 Sign In (docs/wireframes/S1-sign-in.md), with the copy exactly as S1 gives it.
    Self-contained for now: a later step moves it onto the shared layout and
    components. No inline scripts, event-handler or style attributes, and Blade
    escaping only: the Content Security Policy and the uoft-brand skill rule them out.

    $demoAccounts: DemoSeeder::ACCOUNTS when the Demo Accounts panel shows (D-24), else []
    $demoPassword: DemoSeeder::PASSWORD when it shows, else null
--}}
<!DOCTYPE html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $errors->any() ? 'Error: ' : '' }}Sign In | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="/css/tokens.css">
</head>
<body>
    <a class="skip-link" href="#main">Skip to Main Content</a>

    {{-- Signed out: no navigation, no user block, no CSRF meta tag and no session time-out dialog. --}}
    <header class="site-header">
        @if ($demoAccounts !== [])
            <p class="env-banner meta"><span>Demo environment</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span>All people and requests are fictional</span></p>
        @endif
        <a class="site-header__name" href="{{ route('home') }}">{{ config('app.name') }}</a>
    </header>

    <main id="main" tabindex="-1" class="page page--sign-in">
        {{-- One message block: the error summary or an information message, never both. --}}
        @if ($errors->any())
            <div class="error-summary" role="alert" tabindex="-1" autofocus>
                <h2 class="error-summary__title">There Is a Problem</h2>
                <ul class="error-summary__list">
                    @foreach (['email', 'password'] as $field)
                        @if ($errors->has($field))
                            <li><a href="#{{ $field }}">{{ $errors->first($field) }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @elseif (is_string(session('info')))
            <div class="message message--info" tabindex="-1" autofocus>
                <p><span class="visually-hidden">Information: </span>{{ session('info') }}</p>
            </div>
        @endif

        <h1>Sign In</h1>
        <p>Sign in to submit and follow IT service requests.</p>

        {{-- novalidate: every message comes from the server, while the inputs keep required. --}}
        <form class="form" method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            <div class="field{{ $errors->has('email') ? ' field--error' : '' }}">
                <label class="field__label" for="email">Email Address</label>
                @error('email')
                    <p class="field__error" id="email-error"><span class="visually-hidden">Error: </span>{{ $message }}</p>
                @enderror
                <input class="field__input" id="email" name="email" type="email" autocomplete="username" spellcheck="false" required value="{{ is_string(old('email')) ? old('email') : '' }}" @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            </div>

            {{-- The password is never refilled. --}}
            <div class="field{{ $errors->has('password') ? ' field--error' : '' }}">
                <label class="field__label" for="password">Password</label>
                @error('password')
                    <p class="field__error" id="password-error"><span class="visually-hidden">Error: </span>{{ $message }}</p>
                @enderror
                <input class="field__input" id="password" name="password" type="password" autocomplete="current-password" required @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            </div>

            <button class="button button--primary" type="submit">Sign In</button>
        </form>

        <p>This demo uses local accounts. A campus deployment would use UTORid sign-in instead.</p>

        {{-- D-24: each button is a small form posting to the same POST /sign-in, so
             validation, throttling and the new session id are the same as typing. --}}
        @if ($demoAccounts !== [])
            <section class="panel demo-accounts">
                <h2>Demo Accounts</h2>
                <p>Shown only in local environments. All accounts and data are fictional.</p>
                <ul class="demo-accounts__list">
                    @foreach ($demoAccounts as $account)
                        <li class="card demo-accounts__card">
                            <h3 class="meta"><span>{{ $account['name'] }}</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span>{{ $account['role']->label() }}</span></h3>
                            <p class="meta"><span>{{ $account['email'] }}</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span>Password: {{ $demoPassword }}</span></p>
                            <form method="POST" action="{{ route('login.store') }}">
                                @csrf
                                <input type="hidden" name="email" value="{{ $account['email'] }}">
                                <input type="hidden" name="password" value="{{ $demoPassword }}">
                                <button class="button button--secondary" type="submit">Sign In as {{ $account['name'] }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>

    <footer class="site-footer">
        <p class="meta"><span>{{ config('app.name') }}</span><span class="sep"><span aria-hidden="true"> | </span><span class="visually-hidden">, </span></span><span>All times are Eastern Time (Toronto)</span></p>
    </footer>
</body>
</html>
