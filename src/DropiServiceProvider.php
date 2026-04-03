<?php

namespace Dropi\Laravel;

use Illuminate\Support\ServiceProvider;
use Dropi\Laravel\Services\DropiClient;
use Dropi\Laravel\Services\DropiProductService;
use Dropi\Laravel\Services\DropiOrderService;
use Dropi\Laravel\Commands\SyncProductsCommand;
use Dropi\Laravel\Commands\UpdateStockCommand;

class DropiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../config/dropi.php', 'dropi'
        );

        // Bind singletons
        $this->app->singleton(DropiClient::class, function ($app) {
            return new DropiClient(config('dropi'));
        });

        $this->app->singleton(DropiProductService::class, function ($app) {
            return new DropiProductService($app->make(DropiClient::class));
        });

        $this->app->singleton(DropiOrderService::class, function ($app) {
            return new DropiOrderService($app->make(DropiClient::class));
        });

        // Facade
        $this->app->bind('dropi', function ($app) {
            return $app->make(DropiClient::class);
        });
    }

    public function boot(): void
    {
        // Migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        
        // Routes
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        
        // Views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'dropi');

        // Config publishable
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/dropi.php' => config_path('dropi.php'),
            ], 'dropi-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'dropi-migrations');

            // Comandos
            $this->commands([
                SyncProductsCommand::class,
                UpdateStockCommand::class,
            ]);
        }
    }
}