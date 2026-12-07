<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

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
    }
}
