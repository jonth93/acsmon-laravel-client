<?php

declare(strict_types=1);

namespace AcsMon\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired by SyncAlertEventsJob for each open alert event polled from the
 * ACS Monitor API. Listen for this in your own EventServiceProvider to
 * forward into PagerDuty, Opsgenie, ServiceNow, etc.
 */
class AlertEventReceived
{
    use Dispatchable;
    use SerializesModels;

    /** @param array<string, mixed> $event */
    public function __construct(public readonly array $event)
    {
    }

    public function id(): int
    {
        return (int) ($this->event['id'] ?? 0);
    }

    public function severity(): string
    {
        return (string) ($this->event['severity'] ?? 'info');
    }

    public function isOpen(): bool
    {
        return ($this->event['status'] ?? null) === 'open';
    }
}
