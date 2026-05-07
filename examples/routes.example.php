<?php
//
// Example: a tiny status page powered by ACS Monitor. Drop these into
// routes/web.php (or routes/api.php) and adjust the views to match
// your own design.
//

declare(strict_types=1);

use AcsMon\Laravel\Facades\AcsMonitor;
use Illuminate\Support\Facades\Route;

Route::get('/status', function () {
    $monitors = [];
    foreach (AcsMonitor::monitors(['per_page' => 200]) as $m) {
        $monitors[] = $m;
    }
    return view('status.index', ['monitors' => $monitors]);
});

Route::post('/status/{monitor}/recheck', function (int $monitor) {
    AcsMonitor::checkMonitor($monitor);
    return back()->with('flash', "Re-check queued for monitor {$monitor}.");
});

Route::get('/api/uptime/{monitor}', function (int $monitor) {
    return AcsMonitor::monitorUptime($monitor, ['window' => '30d']);
});
