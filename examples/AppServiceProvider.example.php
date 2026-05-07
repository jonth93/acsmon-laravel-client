<?php
//
// Example: forward open critical alerts into PagerDuty whenever
// SyncAlertEventsJob fires AlertEventReceived. Drop the listener body
// into your own EventServiceProvider or a dedicated Listener class.
//

declare(strict_types=1);

namespace App\Providers;

use AcsMon\Laravel\Events\AlertEventReceived;
use AcsMon\Laravel\Facades\AcsMonitor;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(AlertEventReceived::class, function (AlertEventReceived $e) {
            if (!$e->isOpen() || $e->severity() !== 'critical') {
                return;
            }

            Http::asJson()->post('https://events.pagerduty.com/v2/enqueue', [
                'routing_key'  => config('services.pagerduty.routing_key'),
                'event_action' => 'trigger',
                'dedup_key'    => 'acsmon-' . $e->id(),
                'payload' => [
                    'summary'  => ($e->event['monitor']['name'] ?? $e->event['device']['name'] ?? 'ACS Monitor alert')
                                  . ': ' . ($e->event['current_value'] ?? 'down'),
                    'severity' => 'critical',
                    'source'   => 'ACS Monitor',
                    'custom_details' => $e->event,
                ],
            ]);

            AcsMonitor::acknowledgeAlertEvent($e->id(), 'Forwarded to PagerDuty');
        });
    }
}
