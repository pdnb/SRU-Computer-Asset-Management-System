<?php

namespace App\Providers;

use App\Socialite\Providers\UAppOAuthProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

        /** เครื่องในห้องแล็บมักออก NAT IP เดียวกัน จึงจำกัดตาม token ของเครื่อง (ถ้ามี) แทน IP */
        RateLimiter::for('agent', function (Request $request) {
            $token = $request->bearerToken();

            return Limit::perMinute(30)->by($token ? 'agent:'.hash('sha256', $token) : 'agent-ip:'.$request->ip());
        });
    }
}
