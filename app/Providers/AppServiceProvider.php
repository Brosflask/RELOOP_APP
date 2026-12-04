<?php

namespace App\Providers;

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
        // No Vite::prefetch(): it downloaded every page's code (about 100 files) on the
        // first visit. On mobile data each page now loads only what it needs.
    }
}
