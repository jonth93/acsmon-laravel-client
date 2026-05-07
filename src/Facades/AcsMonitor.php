<?php

declare(strict_types=1);

namespace AcsMon\Laravel\Facades;

use AcsMon\Laravel\AcsMonitorClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string login(string $email, string $password)
 * @method static void   logout()
 * @method static ?string token()
 * @method static void   setToken(?string $token)
 *
 * @method static iterable devices(array $query = [])
 * @method static array    device(int $id)
 * @method static array    pollDevice(int $id)
 * @method static array    deviceMetrics(int $id, array $query = [])
 * @method static array    deviceAlerts(int $id, array $query = [])
 *
 * @method static iterable monitors(array $query = [])
 * @method static array    monitor(int $id)
 * @method static array    createMonitor(array $payload)
 * @method static array    checkMonitor(int $id)
 * @method static array    monitorResults(int $id, array $query = [])
 * @method static array    monitorUptime(int $id, array $query = [])
 *
 * @method static iterable alertEvents(array $query = [])
 * @method static array    acknowledgeAlertEvent(int $id, ?string $note = null)
 * @method static array    resolveAlertEvent(int $id, ?string $note = null)
 *
 * @method static array    systemHealth()
 *
 * @see \AcsMon\Laravel\AcsMonitorClient
 */
class AcsMonitor extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AcsMonitorClient::class;
    }
}
