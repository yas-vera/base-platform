<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Auth;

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
         $this->app->booted(function () {
        if (Auth::check()) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(Auth::user()->workspace_id);
        }
    });
    }
}
