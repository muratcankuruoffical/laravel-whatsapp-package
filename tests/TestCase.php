<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use MuratCanKuru\LaravelWhatsappPackage\WhatsappServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function getPackageProviders($app)
    {
        return [
            WhatsappServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app)
    {
        config()->set('database.default', 'testing');

        config()->set('whatsapp.node_service_url', 'http://localhost:3001');
        config()->set('whatsapp.api_key', 'test-api-key');
    }
}
