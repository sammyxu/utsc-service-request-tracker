{{--
    The session time-out warning (S9, D-32), rendered by every signed-in
    layout. public/js/session-timeout.js opens it with showModal() 5 minutes
    before data-lifetime-minutes elapses since page load and focuses its H2.
    Stay Signed In (and Esc on the warning) posts to the keep-alive URL with
    the X-CSRF-TOKEN header; any response but 204 shows data-failure-text
    through textContent and the hidden Go Back form (method="dialog"), which
    closes the dialog so typed text can be copied from the page. The
    keep-alive URL is rendered only once the session.keep-alive route
    exists; without it the script stays idle. Without JavaScript the session
    still ends at the idle limit, without a warning.
--}}
@php
    $keepAlive = \Illuminate\Support\Facades\Route::has('session.keep-alive') ? route('session.keep-alive') : null;
    $signOut = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : null;
@endphp
<dialog id="session-timeout" class="dialog" aria-labelledby="session-timeout-title" data-lifetime-minutes="{{ (int) config('session.lifetime') }}" @if ($keepAlive !== null) data-keep-alive-url="{{ $keepAlive }}" @endif data-failure-text="Your session has already ended. Copy anything you have typed, then sign in again.">
    <h2 class="dialog__title" id="session-timeout-title" tabindex="-1">Your Session Is About to End</h2>
    <p>For your security, you will be signed out in about 5 minutes because there has been no activity. Anything you have typed but not submitted will be lost.</p>
    <div class="button-group">
        <x-button type="button" data-session-timeout-stay>Stay Signed In</x-button>
        @if ($signOut !== null)
            <form method="POST" action="{{ $signOut }}">
                <x-csrf />
                <x-button variant="secondary">Sign Out</x-button>
            </form>
        @endif
    </div>
    <p class="dialog__failure" data-session-timeout-failure tabindex="-1" hidden></p>
    <form class="button-group" method="dialog" data-session-timeout-dismiss hidden>
        <x-button variant="secondary">Go Back</x-button>
    </form>
</dialog>
