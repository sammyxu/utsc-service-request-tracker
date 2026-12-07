<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignInRequest;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Sign In and Sign Out with Laravel's session guard (SD-03); nothing here is
 * custom authentication. Auth::attempt() checks the password inside the
 * framework's timebox, so an unknown email and a wrong password take the same
 * time and get the same message (SD-05). There is no Remember Me.
 */
final class SessionController extends Controller
{
    /**
     * GET /sign-in (S1).
     */
    public function create(): View
    {
        // D-24: the Demo Accounts panel needs both the flag and the local environment.
        $showDemoAccounts = config('demo.show_accounts') === true && app()->environment('local');

        return view('auth.sign-in', [
            'demoAccounts' => $showDemoAccounts ? DemoSeeder::ACCOUNTS : [],
            'demoPassword' => $showDemoAccounts ? DemoSeeder::PASSWORD : null,
        ]);
    }

    /**
     * POST /sign-in, behind the guest middleware and the sign-in limiter.
     */
    public function store(SignInRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->credentials(), remember: false)) {
            // The user id only when the account exists, and never the email (SD-21).
            Log::info('auth.failed', [
                'user_id' => Auth::getLastAttempted()?->getAuthIdentifier(),
                'ip' => $request->ip(),
            ]);

            return redirect()->route('login')
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        // A new session id at sign-in, so a session id fixed before sign-in is worthless.
        $request->session()->regenerate();

        Log::info('auth.signed_in', ['user_id' => Auth::id()]);

        return redirect()->intended(route('requests.index'));
    }

    /**
     * POST /sign-out: ends the session and issues a new CSRF token.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info('auth.signed_out', ['user_id' => $userId]);

        return redirect()->route('login')->with('information', __('auth.signed_out'));
    }
}
