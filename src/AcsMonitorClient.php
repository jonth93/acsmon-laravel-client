<?php

declare(strict_types=1);

namespace AcsMon\Laravel;

use AcsMon\Laravel\Exceptions\AcsMonApiException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use stdClass;

/**
 * Laravel-aware client for the ACS Monitor REST API.
 *
 * Resolves config from `config/acsmon.php`. For raw usage outside
 * Laravel, prefer the `acsmon/api-client` package.
 */
class AcsMonitorClient
{
    private Client $http;
    private ?string $token;

    public function __construct(
        private readonly string $baseUrl,
        ?string $token = null,
        array $httpOptions = [],
    ) {
        if ($baseUrl === '') {
            throw new \InvalidArgumentException(
                'ACS Monitor base URL is not configured. Set ACSMON_BASE_URL in your .env.'
            );
        }

        $this->token = $token;
        $this->http = new Client(array_merge([
            'base_uri'        => rtrim($baseUrl, '/') . '/api/v1/',
            'timeout'         => 30,
            'connect_timeout' => 10,
            'headers'         => ['Accept' => 'application/json'],
        ], $httpOptions));
    }

    // ── Auth ──────────────────────────────────────────────────────────

    public function login(string $email, string $password): string
    {
        $body = $this->request('POST', 'auth/login', ['json' => compact('email', 'password')]);
        if (empty($body['token']) || !is_string($body['token'])) {
            throw new AcsMonApiException('Login response missing token', 200, $body);
        }
        $this->token = $body['token'];
        return $this->token;
    }

    public function logout(): void
    {
        $this->request('POST', 'auth/logout');
        $this->token = null;
    }

    public function token(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): void
    {
        $this->token = $token;
    }

    // ── Devices (SNMP) ────────────────────────────────────────────────

    /** @return iterable<int, array<string,mixed>> */
    public function devices(array $query = []): iterable
    {
        yield from $this->paginated('devices', $query);
    }

    public function device(int $id): array
    {
        return $this->request('GET', "devices/{$id}");
    }

    public function pollDevice(int $id): array
    {
        return $this->request('POST', "devices/{$id}/poll");
    }

    public function deviceMetrics(int $id, array $query = []): array
    {
        return $this->request('GET', "devices/{$id}/metrics", ['query' => $query]);
    }

    public function deviceAlerts(int $id, array $query = []): array
    {
        return $this->request('GET', "devices/{$id}/alerts", ['query' => $query]);
    }

    // ── Service monitors ──────────────────────────────────────────────

    /** @return iterable<int, array<string,mixed>> */
    public function monitors(array $query = []): iterable
    {
        yield from $this->paginated('monitors', $query);
    }

    public function monitor(int $id): array
    {
        return $this->request('GET', "monitors/{$id}");
    }

    public function createMonitor(array $payload): array
    {
        return $this->request('POST', 'monitors', ['json' => $payload]);
    }

    public function checkMonitor(int $id): array
    {
        return $this->request('POST', "monitors/{$id}/check");
    }

    public function monitorResults(int $id, array $query = []): array
    {
        return $this->request('GET', "monitors/{$id}/results", ['query' => $query]);
    }

    public function monitorUptime(int $id, array $query = []): array
    {
        return $this->request('GET', "monitors/{$id}/uptime", ['query' => $query]);
    }

    // ── Alerts ────────────────────────────────────────────────────────

    /** @return iterable<int, array<string,mixed>> */
    public function alertEvents(array $query = []): iterable
    {
        yield from $this->paginated('alert-events', $query);
    }

    public function acknowledgeAlertEvent(int $id, ?string $note = null): array
    {
        return $this->request('POST', "alert-events/{$id}/acknowledge", [
            'json' => $note !== null && $note !== '' ? ['note' => $note] : new stdClass(),
        ]);
    }

    public function resolveAlertEvent(int $id, ?string $note = null): array
    {
        return $this->request('POST', "alert-events/{$id}/resolve", [
            'json' => $note !== null && $note !== '' ? ['note' => $note] : new stdClass(),
        ]);
    }

    // ── System ────────────────────────────────────────────────────────

    public function systemHealth(): array
    {
        return $this->request('GET', 'system/health');
    }

    // ── Internals ─────────────────────────────────────────────────────

    private function paginated(string $endpoint, array $query = []): iterable
    {
        $page = (int) ($query['page'] ?? 1);
        do {
            $payload = $this->request('GET', $endpoint, [
                'query' => array_merge($query, ['page' => $page]),
            ]);
            $rows = $payload['data'] ?? $payload;
            if (!is_array($rows)) {
                return;
            }
            foreach ($rows as $row) {
                yield $row;
            }
            $hasNext = !empty($payload['next_page_url']);
            $page++;
        } while ($hasNext);
    }

    private function request(string $method, string $path, array $options = []): array
    {
        if ($this->token !== null) {
            $options['headers'] = array_merge($options['headers'] ?? [], [
                'Authorization' => 'Bearer ' . $this->token,
            ]);
        }

        try {
            $response = $this->http->request($method, $path, $options);
        } catch (RequestException $e) {
            $resp   = $e->getResponse();
            $status = $resp?->getStatusCode() ?? 0;
            $body   = $resp ? json_decode((string) $resp->getBody(), true) : null;
            $message = is_array($body) && isset($body['message']) && is_string($body['message'])
                ? $body['message']
                : $e->getMessage();

            throw new AcsMonApiException(
                "ACS Monitor API {$method} {$path} failed (HTTP {$status}): {$message}",
                $status,
                is_array($body) ? $body : null,
                $e,
            );
        } catch (GuzzleException $e) {
            throw new AcsMonApiException(
                "ACS Monitor API {$method} {$path} network error: {$e->getMessage()}",
                0,
                null,
                $e,
            );
        }

        $contents = (string) $response->getBody();
        if ($contents === '') {
            return [];
        }

        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            throw new AcsMonApiException(
                "ACS Monitor API {$method} {$path} returned non-JSON body",
                $response->getStatusCode(),
                ['raw' => $contents],
            );
        }

        return $decoded;
    }
}
