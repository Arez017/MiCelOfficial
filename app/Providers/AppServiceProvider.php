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
        // En producción todo va por HTTPS (fotos, enlaces), aunque el proxy hable HTTP por dentro
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
