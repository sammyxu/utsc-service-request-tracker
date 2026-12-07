<?php

declare(strict_types=1);

/*
| Sign-in copy. Laravel merges this file with its own lang/en/auth.php, so only
| these keys change. The copy is final (04 API Design, Sign In and Token
| Issuance; S9 Messages and Session Warning): sentence case, Canadian English,
| no contractions, identical on the web and in the API.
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

];
