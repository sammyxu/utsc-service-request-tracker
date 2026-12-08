<?php

declare(strict_types=1);

/*
| Sign-in copy. Laravel merges this file with its own lang/en/auth.php, so only
| these keys change. The copy is final (04 API Design, Sign In and Token
| Issuance; S1 Sign In; S9 Messages and Session Warning): sentence case for
| messages, Title Case for labels, Canadian English, no contractions; the
| messages are identical on the web and in the API.
*/

return [

    // One message for an unknown email and a wrong password, so the page never
    // confirms that an account exists (SD-05). Web: on Email Address; API: 401.
    'failed' => 'Your email address or password is incorrect.',

    // The sign-in limiter, read with trans_choice(): one form for 1 second, one for the rest.
    'throttle' => 'Too many sign-in attempts. Try again in :seconds second.|Too many sign-in attempts. Try again in :seconds seconds.',

    // Information messages shown on Sign In after a redirect.
    'signed_out' => 'You have signed out.',
    'sign_in_to_continue' => 'Sign in to continue.',
    'session_ended' => 'Your session ended, so your last change was not saved. Sign in, then try again.',

    // The Sign In page (S1). Title Case for the title, heading, labels and button;
    // sentence case for the intro and the campus note (A-03).
    'sign_in' => [
        'title' => 'Sign In',
        'heading' => 'Sign In',
        'intro' => 'Sign in to submit and follow IT service requests.',
        'email' => 'Email Address',
        'password' => 'Password',
        'submit' => 'Sign In',
        'campus_note' => 'This demo uses local accounts. A campus deployment would use UTORid sign-in instead.',
    ],

    // The Demo Accounts panel on Sign In (S1, D-24), local only. Each card's heading is
    // the account's name and role, and its line the email and the password, as
    // " | "-separated items.
    'demo_accounts' => [
        'heading' => 'Demo Accounts',
        'intro' => 'Shown only in local environments. All accounts and data are fictional.',
        // Followed by the password, which the panel keeps on one line.
        'password' => 'Password:',
        'button' => 'Sign In as :name',
    ],

];
