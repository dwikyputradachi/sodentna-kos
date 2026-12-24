<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Fail BEFORE RefreshDatabase can run migrations on the real database.
        // The test suite is designed exclusively for an in-memory SQLite DB.
        $config = $app->make('config');
        if ($app->configurationIsCached()
            || ! $app->environment('testing')
            || $config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || filled($config->get('database.connections.sqlite.url'))) {
            throw new RuntimeException('TEST DIHENTIKAN: wajib APP_ENV=testing, SQLite :memory: dan tanpa cache konfigurasi. Jalankan php artisan config:clear dan cek phpunit.xml.');
        }

        return $app;
    }
}
