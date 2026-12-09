<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Produksi selalu dilayani melalui HTTPS (termasuk di balik reverse proxy).
        // Ini memastikan URL route/asset yang dihasilkan Laravel memakai skema https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
