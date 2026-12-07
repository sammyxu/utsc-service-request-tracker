{{--
    S1 Sign In (docs/wireframes/S1-sign-in.md): GET /sign-in,
    Auth\SessionController@create. On the minimal layout, signed out: no
    navigation, no user block, no CSRF meta tag and no session time-out
    dialog. One message block first in <main>: the error summary (linked to
    Email Address, then Password) or an information message, never both.

    The form posts to POST /sign-in (login.store) with novalidate, so every
    message comes from the server while the inputs keep required (D-30). A
    failed or throttled attempt comes back with its message on Email
    Address, the email kept and the password cleared (never refilled).

    $demoAccounts  DemoSeeder::ACCOUNTS when the Demo Accounts panel shows (D-24), else []
    $demoPassword  DemoSeeder::PASSWORD when it shows, else null
    The layout's showEnvironmentBanner comes from the view composer.
--}}
@extends('layouts.minimal', ['title' => __('auth.sign_in.title'), 'width' => 'sign-in'])

@section('messages')
    <x-messages :order="['email', 'password']" />
@endsection

@section('content')
    <h1>{{ __('auth.sign_in.heading') }}</h1>
    <p>{{ __('auth.sign_in.intro') }}</p>

    <form class="sign-in-form" method="POST" action="{{ route('login.store') }}" novalidate>
        <x-csrf />
        <x-field.text name="email" type="email" :label="__('auth.sign_in.email')" autocomplete="username" spellcheck="false" required />
        <x-field.text name="password" type="password" :label="__('auth.sign_in.password')" autocomplete="current-password" required />
        <div class="button-group">
            <x-button>{{ __('auth.sign_in.submit') }}</x-button>
        </div>
    </form>

    <p class="sign-in-note">{{ __('auth.sign_in.campus_note') }}</p>

    @if ($demoAccounts !== [])
        <x-demo-accounts :accounts="$demoAccounts" :password="(string) $demoPassword" />
    @endif
@endsection
