<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the application, and stop before RefreshDatabase runs migrate:fresh
     * if the tests are about to use a real database.
     *
     * That happens when DB_* variables leak in from the shell or the config is cached.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_testing')) {
            throw new RuntimeException(
                "Refusing to run tests against the [{$connection}] database [{$database}], because RefreshDatabase would wipe it. "
                .'Tests must use in-memory SQLite (phpunit.xml) or a database whose name ends in "_testing", such as food_menu_testing. '
                .'Run `php artisan config:clear` and check that the shell does not export DB_* variables.'
            );
        }

        return $app;
    }
}
