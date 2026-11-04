<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation\Tests;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use Staegi\ApiFoundation\ApiFoundationServiceProvider;
use Staegi\ApiFoundation\ProblemRenderers;
use Throwable;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        // As an application registers it in bootstrap/app.php.
        $handler = $this->app->make(ExceptionHandler::class);
        if ($handler instanceof Handler) {
            $handler->renderable(fn (Throwable $e) => $this->app->make(ProblemRenderers::class)->render($e));
        }
    }

    protected function getPackageProviders($app): array
    {
        return [ApiFoundationServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'https://api.example.test');
        $app['config']->set('cache.default', 'array');
    }
}
