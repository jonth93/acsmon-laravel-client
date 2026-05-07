<?php

declare(strict_types=1);

use AcsMon\Laravel\Events\AlertEventReceived;

it('exposes id, severity and open status from the event payload', function () {
    $event = new AlertEventReceived([
        'id'       => 9821,
        'severity' => 'critical',
        'status'   => 'open',
        'monitor'  => ['id' => 117, 'name' => 'Public website'],
    ]);

    expect($event->id())->toBe(9821);
    expect($event->severity())->toBe('critical');
    expect($event->isOpen())->toBeTrue();
    expect($event->event['monitor']['name'])->toBe('Public website');
});

it('falls back to safe defaults when payload fields are missing', function () {
    $event = new AlertEventReceived([]);

    expect($event->id())->toBe(0);
    expect($event->severity())->toBe('info');
    expect($event->isOpen())->toBeFalse();
});

it('reports non-open statuses as not open', function () {
    foreach (['acknowledged', 'resolved', 'closed'] as $status) {
        $event = new AlertEventReceived(['id' => 1, 'status' => $status]);
        expect($event->isOpen())->toBeFalse();
    }
});
