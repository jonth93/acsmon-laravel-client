<?php
//
// Example: schedule SyncAlertEventsJob every minute so AlertEventReceived
// fires for any new open critical alerts. Add to app/Console/Kernel.php
// (Laravel 10) or bootstrap/app.php (Laravel 11+).
//

declare(strict_types=1);

namespace App\Console;

use AcsMon\Laravel\Jobs\SyncAlertEventsJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new SyncAlertEventsJob())
            ->everyMinute()
            ->withoutOverlapping()
            ->name('acsmon-sync-alerts');
    }
}
