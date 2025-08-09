<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\ShopRepository;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->singleton(ShopRepository::class, function ($app) {
            return new ShopRepository();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        URL::forceScheme('https');
        // if (config('app.env') !== 'local') {
        //     URL::forceScheme('https');
        // }
    }
}
