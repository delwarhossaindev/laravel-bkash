<?php

namespace Delwarhossaindev\Bkash;

use Illuminate\Support\ServiceProvider;

class BkashServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/bkash.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/bkash.php' => config_path('bkash.php'),
            ], 'bkash-config');

            $this->publishes([
                __DIR__ . '/../database/migrations/' => database_path('migrations'),
            ], 'bkash-migrations');
        }
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/bkash.php',
            'bkash'
        );

        $this->app->singleton(Bkash::class, function () {
            return new Bkash();
        });
    }
}
