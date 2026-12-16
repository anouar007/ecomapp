<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\View\Composers\StorefrontComposer::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer(
            ['layouts.frontend', 'frontend.home'],
            \App\View\Composers\StorefrontComposer::class
        );

        Paginator::useBootstrapFive();
        \App\Models\Order::observe(\App\Observers\OrderObserver::class);

        // Implicitly grant "Admin" role all permissions
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Admin') ? true : null;
        });

        try {
            // Override App Name
            if ($appName = \App\Models\Setting::get('app_name')) {
                config(['app.name' => $appName]);
            }

            // Override Timezone
            if ($timezone = \App\Models\Setting::get('timezone')) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }

            // Override Locale
            if ($locale = \App\Models\Setting::get('language')) {
                config(['app.locale' => $locale]);
                \App::setLocale($locale);
            }
        } catch (\Throwable $e) {
            // Fail silently during early setup/migrations
        }
    }
}
