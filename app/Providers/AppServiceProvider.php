<?php

namespace App\Providers;

use App\Socialite\Providers\UAppOAuthProvider;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;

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
        Socialite::extend('uapp', function ($app) {
            $config = $app['config']['services.uapp'];

            return Socialite::buildProvider(UAppOAuthProvider::class, $config);
        });
    }
}
