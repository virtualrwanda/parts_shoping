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
        \App\Models\Product::observe(\App\Observers\ProductNewsletterObserver::class);
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.simple-default');
        \Illuminate\Pagination\Paginator::defaultView('pagination.default');
    }
}
