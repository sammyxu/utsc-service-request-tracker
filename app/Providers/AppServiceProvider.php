<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LimiterKey;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The 4xx error views that show the signed-in viewer (S8). The 500 and 503
     * views are left out: they make no session or authentication calls.
     */
    private const VIEWER_ERROR_VIEWS = ['401', '402', '403', '404', '419', '429', '4xx'];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, lazy loading, unknown attributes and attributes that
        // mass assignment would silently drop all throw (SD-11).
        Model::shouldBeStrict(! $this->app->isProduction());

        // now() returns an immutable date, so one command's clock cannot be changed by accident.
        Date::use(CarbonImmutable::class);

        // migrate:fresh, db:wipe and the like refuse to run in production (SD-27).
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Laravel hashes named-limiter keys with MD5. The keys below are already
        // HMAC-SHA-256 digests (LimiterKey), so that hashing is switched off (SD-04, SD-29).
        ThrottleRequests::shouldHashKeys(false);

        $this->configureSignInLimiter();
        $this->configureServiceRequestBinding();
        $this->configureViewComposers();
    }

    /**
     * The sign-in limiter, on POST /sign-in and POST /api/v1/tokens (SD-04): 5 attempts a
     * minute for one email address from one IP address, and 20 a minute from one IP
     * address, with no account lockout. An email sent as anything but a string counts as
     * empty, so it never reaches Str::lower().
     */
    private function configureSignInLimiter(): void
    {
        RateLimiter::for('sign-in', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(5)->by('email-ip:'.LimiterKey::digest($email.'|'.$request->ip())),
                Limit::perMinute(20)->by('ip:'.LimiterKey::digest((string) $request->ip())),
            ];
        });
    }

    /**
     * Every {serviceRequest} parameter, web and API, is digits only and resolves
     * through visibleTo for the signed-in user, so a missing request and someone
     * else's are the same 404 (SD-07, D-16). Route binding runs after the auth
     * middleware, so the user is the session's (web) or the token's (API).
     */
    private function configureServiceRequestBinding(): void
    {
        Route::pattern('serviceRequest', '[0-9]+');

        Route::bind('serviceRequest', function (string $value): ServiceRequest {
            $user = request()->user();

            if (! $user instanceof User) {
                throw (new ModelNotFoundException)->setModel(ServiceRequest::class, [$value]);
            }

            return ServiceRequest::query()->visibleTo($user)->whereKey((int) $value)->firstOrFail();
        });
    }

    /**
     * The shared layouts take simple values only (the layout makes no database or
     * authentication calls of its own). These composers supply them, and never
     * overwrite a value the view was given:
     * - viewer, on layouts.app and the 4xx error views: the signed-in user's name,
     *   role code and role label, or null for a guest;
     * - showEnvironmentBanner, on both layouts: true only when demo features are on
     *   and the environment is local (D-24), the same condition as the Demo
     *   Accounts panel. The minimal layout gets nothing else, so a 500 or 503
     *   page still makes no session or authentication calls.
     */
    private function configureViewComposers(): void
    {
        $errorViews = [];

        foreach (self::VIEWER_ERROR_VIEWS as $code) {
            $errorViews[] = 'errors::'.$code;
            $errorViews[] = 'errors.'.$code;
        }

        View::composer(['layouts.app', ...$errorViews], function (ViewInstance $view): void {
            if (! array_key_exists('viewer', $view->getData())) {
                $view->with('viewer', self::viewer(Auth::user()));
            }
        });

        View::composer(['layouts.app', 'layouts.minimal'], function (ViewInstance $view): void {
            if (! array_key_exists('showEnvironmentBanner', $view->getData())) {
                $view->with('showEnvironmentBanner', config('demo.show_accounts') === true && $this->app->environment('local'));
            }
        });
    }

    /**
     * The viewer as the layouts take it.
     *
     * @return array{name: string, role: string, role_label: string}|null
     */
    private static function viewer(mixed $user): ?array
    {
        if (! $user instanceof User) {
            return null;
        }

        return ['name' => $user->name, 'role' => $user->role->value, 'role_label' => $user->role->label()];
    }
}
