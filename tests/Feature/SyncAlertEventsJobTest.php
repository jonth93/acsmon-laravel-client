<?php

declare(strict_types=1);

use AcsMon\Laravel\AcsMonitorClient;
use AcsMon\Laravel\Events\AlertEventReceived;
use AcsMon\Laravel\Jobs\SyncAlertEventsJob;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake([AlertEventReceived::class]);
});

it('dispatches AlertEventReceived for every event returned by the API', function () {
    $client = $this->fakeClient([
        $this->jsonResponse(200, [
            'data' => [
                ['id' => 1, 'severity' => 'critical', 'status' => 'open'],
                ['id' => 2, 'severity' => 'critical', 'status' => 'open'],
            ],
            'next_page_url' => null,
        ]),
    ]);

    $this->app->instance(AcsMonitorClient::class, $client);

    (new SyncAlertEventsJob())->handle($client);

    Event::assertDispatchedTimes(AlertEventReceived::class, 2);
    Event::assertDispatched(AlertEventReceived::class, fn ($e) => $e->id() === 1);
    Event::assertDispatched(AlertEventReceived::class, fn ($e) => $e->id() === 2);
});

it('walks pagination and dispatches once per row across pages', function () {
    $client = $this->fakeClient([
        $this->jsonResponse(200, [
            'data' => [['id' => 1, 'severity' => 'critical', 'status' => 'open']],
            'next_page_url' => 'https://monitoring.test/api/v1/alert-events?page=2',
        ]),
        $this->jsonResponse(200, [
            'data' => [['id' => 2, 'severity' => 'critical', 'status' => 'open']],
            'next_page_url' => null,
        ]),
    ]);

    (new SyncAlertEventsJob())->handle($client);

    Event::assertDispatchedTimes(AlertEventReceived::class, 2);
});

it('uses the default open+critical filter when none is given', function () {
    $client = $this->fakeClient([
        $this->jsonResponse(200, ['data' => [], 'next_page_url' => null]),
    ]);

    (new SyncAlertEventsJob())->handle($client);

    $query = $this->recordedRequests()[0]->getUri()->getQuery();
    expect($query)->toContain('filter%5Bstatus%5D=open');
    expect($query)->toContain('filter%5Bseverity%5D=critical');
    expect($query)->toContain('sort=-triggered_at');
});

it('respects a custom filter passed to the constructor', function () {
    $client = $this->fakeClient([
        $this->jsonResponse(200, ['data' => [], 'next_page_url' => null]),
    ]);

    (new SyncAlertEventsJob(['filter[severity]' => 'warning']))->handle($client);

    $query = $this->recordedRequests()[0]->getUri()->getQuery();
    expect($query)->toContain('filter%5Bseverity%5D=warning');
    expect($query)->not->toContain('filter%5Bstatus%5D=open');
});

it('honours the configured queue connection and queue', function () {
    config([
        'acsmon.queue.connection' => 'redis',
        'acsmon.queue.queue'      => 'alerts',
    ]);

    $job = new SyncAlertEventsJob();

    expect($job->connection)->toBe('redis');
    expect($job->queue)->toBe('alerts');
});

it('emits no events when the API returns no rows', function () {
    $client = $this->fakeClient([
        $this->jsonResponse(200, ['data' => [], 'next_page_url' => null]),
    ]);

    (new SyncAlertEventsJob())->handle($client);

    Event::assertNotDispatched(AlertEventReceived::class);
});
