<?php

declare(strict_types=1);

use AcsMon\Laravel\AcsMonitorClient;
use AcsMon\Laravel\Facades\AcsMonitor;

it('binds AcsMonitorClient as a singleton in the container', function () {
    $a = app(AcsMonitorClient::class);
    $b = app(AcsMonitorClient::class);

    expect($a)->toBeInstanceOf(AcsMonitorClient::class);
    expect($a)->toBe($b);
});

it('resolves the same instance via the "acsmon" alias', function () {
    expect(app('acsmon'))->toBe(app(AcsMonitorClient::class));
});

it('reads configuration from config/acsmon.php', function () {
    config(['acsmon.token' => 'configured-token']);
    app()->forgetInstance(AcsMonitorClient::class);

    $client = app(AcsMonitorClient::class);

    expect($client->token())->toBe('configured-token');
});

it('throws when base_url is missing', function () {
    config(['acsmon.base_url' => '', 'acsmon.token' => null]);
    app()->forgetInstance(AcsMonitorClient::class);

    app(AcsMonitorClient::class);
})->throws(InvalidArgumentException::class);

it('exposes the facade on the AcsMonitor accessor', function () {
    expect(AcsMonitor::getFacadeRoot())->toBeInstanceOf(AcsMonitorClient::class);
});

it('publishes the config file under the acsmon-config tag', function () {
    $expectedSource = realpath(__DIR__ . '/../../config/acsmon.php');
    $paths = collect(\Illuminate\Support\ServiceProvider::pathsToPublish(
        \AcsMon\Laravel\AcsMonitorServiceProvider::class,
        'acsmon-config',
    ));

    expect($paths)->not->toBeEmpty();
    expect($paths->keys()->map(fn ($p) => realpath($p))->all())
        ->toContain($expectedSource);
});
