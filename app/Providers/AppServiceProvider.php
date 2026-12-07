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

        $this->configureRateLimiting();
        $this->configureRequestBinding();
    }

    /**
     * The limiters (04 API Design, Throttling). Their keys are already HMAC-SHA-256
     * digests or user ids, so Laravel's own key hashing, which is MD5, is switched
     * off, and the cache table holds no plain email or IP addresses (SD-04, SD-29).
     */
    private function configureRateLimiting(): void
    {
        ThrottleRequests::shouldHashKeys(false);

        // POST /sign-in and POST /api/v1/tokens: 5 a minute for one email from one
        // address, and 20 a minute from one address. An email that is not a string
        // counts as empty, so an array never reaches Str::lower().
        RateLimiter::for('sign-in', fn (Request $request): array => [
            Limit::perMinute(5)->by('email-ip:'.LimiterKey::digest((is_string($email = $request->input('email')) ? Str::lower($email) : '').'|'.$request->ip())),
            Limit::perMinute(20)->by('ip:'.LimiterKey::digest((string) $request->ip())),
        ]);

        // Every other /api/v1 route: 60 a minute per user. Authentication runs first,
        // so the address only counts if a route ever skips it.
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
