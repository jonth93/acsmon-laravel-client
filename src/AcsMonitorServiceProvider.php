<?php

declare(strict_types=1);

namespace AcsMon\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AcsMonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/acsmon.php', 'acsmon');

        $this->app->singleton(AcsMonitorClient::class, function (Application $app): AcsMonitorClient {
            $config = $app['config']->get('acsmon');

            $client = new AcsMonitorClient(
                baseUrl: (string) ($config['base_url'] ?? ''),
                token:   $config['token'] ?? null,
                httpOptions: $config['http'] ?? [],
            );

            // Optional fallback: trade email/password for a token at first use.
            if ($client->token() === null
                && !empty($config['email'])
                && !empty($config['password'])
            ) {
                $client->login((string) $config['email'], (string) $config['password']);
            }

            return $client;
        });

        $this->app->alias(AcsMonitorClient::class, 'acsmon');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/acsmon.php' => $this->app->configPath('acsmon.php'),
            ], 'acsmon-config');
        }
    }

    /** @return array<int, string> */
    public function provides(): array
    {
        return [AcsMonitorClient::class, 'acsmon'];
    }
}
