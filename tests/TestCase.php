<?php

declare(strict_types=1);

namespace AcsMon\Laravel\Tests;

use AcsMon\Laravel\AcsMonitorClient;
use AcsMon\Laravel\AcsMonitorServiceProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Orchestra\Testbench\TestCase as Orchestra;
use Psr\Http\Message\RequestInterface;

abstract class TestCase extends Orchestra
{
    /** @var array<int, array{request: RequestInterface, options: array<string, mixed>}> */
    protected array $recordedRequests = [];

    protected function getPackageProviders($app): array
    {
        return [AcsMonitorServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('acsmon.base_url', 'https://monitoring.test');
        $app['config']->set('acsmon.token', 'test-token');
        $app['config']->set('acsmon.email', null);
        $app['config']->set('acsmon.password', null);
    }

    /**
     * Build a client backed by Guzzle's MockHandler so tests never hit
     * the network. Each Response in $queue is consumed in order.
     *
     * @param array<int, Response|\Throwable> $queue
     */
    protected function fakeClient(array $queue, ?string $token = 'test-token'): AcsMonitorClient
    {
        $this->recordedRequests = [];

        $mock = new MockHandler($queue);
        $stack = HandlerStack::create($mock);

        $stack->push(Middleware::history($this->recordedRequests));

        $client = new AcsMonitorClient(
            baseUrl: 'https://monitoring.test',
            token: $token,
            httpOptions: ['handler' => $stack],
        );

        return $client;
    }

    /** Helper: jsonify a fixture array into a Guzzle Response. */
    protected function jsonResponse(int $status, array $body): Response
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode($body, JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<int, RequestInterface> */
    protected function recordedRequests(): array
    {
        return array_map(fn ($entry) => $entry['request'], $this->recordedRequests);
    }
}
