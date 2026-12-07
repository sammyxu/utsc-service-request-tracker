<?php

declare(strict_types=1);

/*
| Shell copy shared by every page: the layouts, the header and footer, the
| environment banner, the message prefixes, the session time-out warning (S9)
| and the error pages (S8). Sentence case for body copy and messages, Title
| Case for headings, labels and buttons, Canadian English, no contractions.
*/

return [

    // The page title (wireframes README, Screen Inventory): ":page | Campus IT Service
    // Request Tracker", with "Error: " in front while an error summary shows.
    'page_title' => ':page | :app',
    'page_title_with_errors' => 'Error: :page | :app',

    // The skip link, the header band and the footer (wireframes README, Layout and Navigation).
    'skip_link' => 'Skip to Main Content',
    'nav' => [
        'label' => 'Main',
        'my_requests' => 'My Requests',
        'new_request' => 'New Request',
        'request_queue' => 'Request Queue',
    ],
    'sign_out' => 'Sign Out',
    'time_zone' => 'All times are Eastern Time (Toronto)',

    // The environment banner (sentence case), shown as two " | "-separated items.
    'environment_banner' => [
        'environment' => 'Demo environment',
        'data' => 'All people and requests are fictional',
    ],

    // The message block (S9): visually hidden prefixes and the error summary heading.
    'messages' => [
        'success' => 'Success:',
        'information' => 'Information:',
        'error_summary' => 'There Is a Problem',
    ],

    // Visually hidden prefixes on badges outside tables.
    'badges' => [
        'state' => 'State:',
        'priority' => 'Priority:',
    ],

    // The session time-out warning (S9, D-32).
    'session_timeout' => [
        'heading' => 'Your Session Is About to End',
        'body' => 'For your security, you will be signed out in about 5 minutes because there has been no activity. Anything you have typed but not submitted will be lost.',
        'stay' => 'Stay Signed In',
        'sign_out' => 'Sign Out',
        'failure' => 'Your session has already ended. Copy anything you have typed, then sign in again.',
        'go_back' => 'Go Back',
    ],

    // The error pages (S8). Each code has its page title, heading and sentence-case body;
    // the eyebrow, the Reference label and the links are shared.
    'error_pages' => [
        'eyebrow' => 'Error :code',
        'reference' => 'Reference:',
        'links' => [
            'requester' => 'Go to My Requests',
            'agent' => 'Go to Request Queue',
            'guest' => 'Go to Sign In',
            'home' => 'Go to the Home Page',
        ],
        // :reason is the policy's denial message, or errors.forbidden when there is none.
        'forbidden' => [
            'title' => 'Access Denied',
            'heading' => 'You Do Not Have Access to This Page',
            'body' => ':reason If you think this is a mistake, contact IT support and quote the reference below.',
        ],
        'not_found' => [
            'title' => 'Page Not Found',
            'heading' => 'Page Not Found',
            'body' => 'We could not find that page. Check the address, or use the link below to continue.',
        ],
        'page_expired' => [
            'title' => 'Page Expired',
            'heading' => 'This Page Has Expired',
            'body' => 'Your last action was not saved because this page was out of date, for example after a long time without activity or after signing in or out in another tab. Go back, reload the page and try again.',
        ],
        // :wait is wait (read with trans_choice() from Retry-After) or wait_unknown.
        'too_many_attempts' => [
            'title' => 'Too Many Attempts',
            'heading' => 'Too Many Attempts',
            'body' => 'You have tried this too many times in a short period. :wait',
            'wait' => 'Wait :seconds second, then try again.|Wait :seconds seconds, then try again.',
            'wait_unknown' => 'Wait a minute, then try again.',
        ],
        'server_error' => [
            'title' => 'Something Went Wrong',
            'heading' => 'Something Went Wrong',
            'body' => 'An unexpected problem stopped this page from loading. It has been logged. Try again in a few minutes. If it keeps happening, contact IT support and quote the reference below.',
        ],
        'unavailable' => [
            'title' => 'Temporarily Unavailable',
            'heading' => 'The Tracker Is Temporarily Unavailable',
            'body' => 'It is being updated. Try again in a few minutes.',
        ],
        // Any other 4xx, such as 401, 405 or 413.
        'other' => [
            'title' => 'Request Not Completed',
            'heading' => 'We Could Not Complete That Action',
            'body' => 'Go back and try again. If it keeps happening, contact IT support and quote the reference below.',
        ],
    ],

];
