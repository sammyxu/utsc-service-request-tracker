{{--
    The Demo Accounts panel on Sign In (S1, D-24): a tinted panel with one card
    per account, in seed order. Each card's heading is ":name | :role" (an H3
    under the panel's H2, so screen-reader users can jump from account to
    account), its line ":email | Password: :password" (the password never
    breaks at its hyphen, so it is not misread), and its button a small
    form posting the account's email and password to the normal POST
    /sign-in, so validation, throttling and the new session id are the same
    as typing them. There is no second way in.

    :accounts  DemoSeeder::ACCOUNTS: a list of ['name' => string, 'email' =>
               string, 'role' => App\Enums\Role]
    :password  DemoSeeder::PASSWORD

    The page renders it only when config('demo.show_accounts') is true and the
    environment is local (SessionController passes [] otherwise).
--}}
@props(['accounts' => [], 'password' => ''])
<section {{ $attributes->class(['panel', 'demo-accounts']) }} aria-labelledby="demo-accounts-title">
    <h2 id="demo-accounts-title">{{ __('auth.demo_accounts.heading') }}</h2>
    <p>{{ __('auth.demo_accounts.intro') }}</p>
    <ul class="demo-accounts__list">
        @foreach ($accounts as $account)
            <li class="card demo-accounts__card">
                <h3 class="demo-accounts__name"><x-meta :items="[$account['name'], $account['role']->label()]" /></h3>
                <p class="demo-accounts__credentials"><x-meta :items="[$account['email']]">{{ __('auth.demo_accounts.password') }} <span class="demo-accounts__password">{{ $password }}</span></x-meta></p>
                <form method="POST" action="{{ route('login.store') }}">
                    <x-csrf />
                    <input type="hidden" name="email" value="{{ $account['email'] }}">
                    <input type="hidden" name="password" value="{{ $password }}">
                    <x-button variant="secondary">{{ __('auth.demo_accounts.button', ['name' => $account['name']]) }}</x-button>
                </form>
            </li>
        @endforeach
    </ul>
</section>
