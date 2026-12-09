<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class ApiFoundationServiceProvider extends ServiceProvider
{
    private const CONFIG = 'api-foundation';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/api-foundation.php', self::CONFIG);

        $this->app->singleton(Problems::class, function (Application $app): Problems {
            $config = $app->make(Config::class);
            $base = $config->get(self::CONFIG.'.problem_base_uri');
            $appUrl = $config->get('app.url');

            return new Problems(match (true) {
                is_string($base) && $base !== '' => $base,
                is_string($appUrl) => rtrim($appUrl, '/').'/problems',
                default => '/problems',
            });
        });

        // Not a singleton: resolved when an error is rendered, with app.debug as it is then.
        $this->app->bind(ProblemRenderers::class, fn (Application $app): ProblemRenderers => new ProblemRenderers(
            $app->make(Problems::class),
            $app->make(Config::class)->get('app.debug') === true,
        ));

        $this->app->singleton(DocsCredentials::class, function (Application $app): DocsCredentials {
            $config = $app->make(Config::class);
            $username = $config->get(self::CONFIG.'.docs.username');
            $password = $config->get(self::CONFIG.'.docs.password');
            $openIn = (array) $config->get(self::CONFIG.'.docs.open_in', []);

            return new DocsCredentials(
                username: is_string($username) ? $username : '',
                password: is_string($password) ? $password : '',
                openIn: array_values(array_filter($openIn, is_string(...))),
            );
        });

        $this->app->singleton(SupportedLocales::class, fn (Application $app): SupportedLocales => SupportedLocales::fromConfig(
            (array) $app->make(Config::class)->get(self::CONFIG.'.locales', []),
        ));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/api-foundation.php' => $this->app->configPath('api-foundation.php'),
        ], 'api-foundation-config');

        // German for Laravel's "(and 2 more errors)" in validation problem details.
        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
    }
}
