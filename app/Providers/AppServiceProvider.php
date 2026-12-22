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
        \Illuminate\Pagination\Paginator::defaultView('partials.pagination');

        // The homepage and public layout both need the editable branding values.
        \Illuminate\Support\Facades\View::composer(['home', 'layouts.app'], function ($view) {
            $view->with('siteSettings', \App\Support\SiteSettings::all());
        });

        // Ticker data available to every public page via the main layout.
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $view->with('tickerSnapshot', app(\App\Services\MarketData::class)->snapshot());
        });
    }
}
