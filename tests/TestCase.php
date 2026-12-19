<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function be(UserContract $user, $guard = null)
    {
        $guardName = $guard ?: $this->app['auth']->getDefaultDriver();
        if ($this->app->bound('session.store') && $this->app['auth']->guard($guardName)->id() !== $user->getAuthIdentifier()) {
            $this->app['session.store']->forget('password_hash_'.$guardName);
        }

        return parent::be($user, $guard);
    }

    /**
     * Creates the application.
     *
     * Compatible with Laravel 10, 11, and 12/13 application bootstrappers.
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if (is_object($app) && method_exists($app, 'create')) {
            return $app->create();
        }

        if (is_object($app) && method_exists($app, 'make')) {
            $app->make(Kernel::class)->bootstrap();
        }

        return $app;
    }
}
