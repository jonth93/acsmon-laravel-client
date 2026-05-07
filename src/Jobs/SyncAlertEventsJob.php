<?php

declare(strict_types=1);

namespace AcsMon\Laravel\Jobs;

use AcsMon\Laravel\AcsMonitorClient;
use AcsMon\Laravel\Events\AlertEventReceived;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Polls ACS Monitor for open alert events and dispatches an
 * AlertEventReceived event for each one. Schedule this every minute (or
 * whatever frequency you prefer) in your console kernel, then handle the
 * event to forward incidents into your incident-management system.
 */
class SyncAlertEventsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    /** @param array<string, scalar>|null $filter */
    public function __construct(
        public readonly ?array $filter = null,
    ) {
        $config = config('acsmon.queue', []);
        if (!empty($config['connection'])) {
            $this->onConnection($config['connection']);
        }
        if (!empty($config['queue'])) {
            $this->onQueue($config['queue']);
        }
    }

    public function handle(AcsMonitorClient $api): void
    {
        $query = $this->filter ?? [
            'filter[status]'   => 'open',
            'filter[severity]' => 'critical',
            'sort'             => '-triggered_at',
        ];

        foreach ($api->alertEvents($query) as $event) {
            event(new AlertEventReceived($event));
        }
    }
}
