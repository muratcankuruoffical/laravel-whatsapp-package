<?php

namespace MuratCanKuru\LaravelWhatsappPackage;

use Illuminate\Support\ServiceProvider;
use MuratCanKuru\LaravelWhatsappPackage\Console\Commands\CleanupWhatsappSessions;
use MuratCanKuru\LaravelWhatsappPackage\Console\Commands\InstallWhatsappBridge;
use MuratCanKuru\LaravelWhatsappPackage\Console\Commands\WhatsappHealthCheck;
use MuratCanKuru\LaravelWhatsappPackage\Services\WhatsappService;

class WhatsappServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge package config with app config
        $this->mergeConfigFrom(
            __DIR__ . '/../config/whatsapp.php',
            'whatsapp'
        );

        // Register the main service
        $this->app->singleton(WhatsappService::class, function ($app) {
            return new WhatsappService();
        });

        // Register facade
        $this->app->bind('whatsapp', function ($app) {
            return $app->make(WhatsappService::class);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->bootConfig();
        $this->bootMigrations();
        $this->bootRoutes();
        $this->bootCommands();
        $this->bootPublishing();
    }

    /**
     * Boot configuration.
     */
    protected function bootConfig(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/whatsapp.php' => config_path('whatsapp.php'),
            ], 'whatsapp-config');
        }
    }

    /**
     * Boot migrations.
     */
    protected function bootMigrations(): void
    {
        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
            
            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'whatsapp-migrations');
        }
    }

    /**
     * Boot routes.
     */
    protected function bootRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
    }

    /**
     * Boot commands.
     */
    protected function bootCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanupWhatsappSessions::class,
                InstallWhatsappBridge::class,
                WhatsappHealthCheck::class,
            ]);
        }
    }

    /**
     * Boot publishing.
     */
    protected function bootPublishing(): void
    {
        if ($this->app->runningInConsole()) {
            // Publish Node.js bridge files
            $this->publishes([
                __DIR__ . '/../stubs/node-bridge' => base_path('whatsapp-bridge'),
            ], 'whatsapp-bridge');

            // Publish views if any
            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/whatsapp'),
            ], 'whatsapp-views');

            // Publish assets
            $this->publishes([
                __DIR__ . '/../resources/js' => resource_path('js/vendor/whatsapp'),
            ], 'whatsapp-assets');

            // Publish everything
            $this->publishes([
                __DIR__ . '/../config/whatsapp.php' => config_path('whatsapp.php'),
                __DIR__ . '/../database/migrations' => database_path('migrations'),
                __DIR__ . '/../stubs/node-bridge' => base_path('whatsapp-bridge'),
            ], 'whatsapp');
        }
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            WhatsappService::class,
            'whatsapp',
        ];
    }
}
