<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LimiterKey;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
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
        // HMAC-SHA-256 digests (LimiterKey) or user ids, so that hashing is switched
        // off and the cache table holds no plain email or IP address (SD-04, SD-29).
        ThrottleRequests::shouldHashKeys(false);

        $this->configureSignInLimiter();
        $this->configureApiLimiter();
        $this->configureRequestBinding();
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
     * The api limiter (04 API Design, Throttling): 60 requests a minute per user on every
     * other /api/v1 route. Authentication runs first, so the address only counts if a
     * route ever skips it.
     */
    private function configureApiLimiter(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $user = $request->user();

            return Limit::perMinute(60)->by($user instanceof User
                ? 'user:'.$user->id
                : 'ip:'.LimiterKey::digest((string) $request->ip()));
        });
    }

    /**
     * Visibility before permission (SD-07): every route names its request
     * parameter {serviceRequest}, which is digits only and resolves only to a
     * request the signed-in user may see. Anything else, including another
     * requester's request, is the same 404 as an id that does not exist.
     * Authentication runs before bindings, so a user is always signed in here.
     */
    private function configureRequestBinding(): void
    {
        Route::pattern('serviceRequest', '[0-9]+');

        Route::bind('serviceRequest', function (string $value): ServiceRequest {
            $user = request()->user();

            if (! $user instanceof User) {
                throw new AuthenticationException;
            }

            return ServiceRequest::query()->visibleTo($user)->findOrFail($value);
        });
    }
}
