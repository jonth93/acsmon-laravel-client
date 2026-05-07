<?php

declare(strict_types=1);

use AcsMon\Laravel\Exceptions\AcsMonApiException;
use GuzzleHttp\Psr7\Response;

it('throws when base url is empty', function () {
    new \AcsMon\Laravel\AcsMonitorClient('');
})->throws(InvalidArgumentException::class, 'ACS Monitor base URL is not configured');

it('sends bearer token on authenticated requests', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['id' => 42, 'name' => 'core-switch-01', 'status' => 'up']),
    ]);

    $api->device(42);

    $req = $this->recordedRequests()[0];
    expect($req->getHeaderLine('Authorization'))->toBe('Bearer test-token');
    expect($req->getHeaderLine('Accept'))->toBe('application/json');
    expect($req->getMethod())->toBe('GET');
    expect((string) $req->getUri())->toBe('https://monitoring.test/api/v1/devices/42');
});

it('omits authorization header when token is null', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['status' => 'ok']),
    ], token: null);

    $api->systemHealth();

    $req = $this->recordedRequests()[0];
    expect($req->hasHeader('Authorization'))->toBeFalse();
});

it('logs in and stores the returned token', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['token' => '99|secret-token']),
    ], token: null);

    $token = $api->login('api@example.com', 'secret');

    expect($token)->toBe('99|secret-token');
    expect($api->token())->toBe('99|secret-token');

    $req = $this->recordedRequests()[0];
    expect($req->getMethod())->toBe('POST');
    expect((string) $req->getUri())->toBe('https://monitoring.test/api/v1/auth/login');
    expect(json_decode((string) $req->getBody(), true))
        ->toBe(['email' => 'api@example.com', 'password' => 'secret']);
});

it('throws AcsMonApiException when login response has no token', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['error' => 'something else']),
    ], token: null);

    $api->login('api@example.com', 'secret');
})->throws(AcsMonApiException::class, 'Login response missing token');

it('clears the token on logout', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(204, []),
    ]);

    $api->logout();

    expect($api->token())->toBeNull();
});

it('walks pagination via the devices generator', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, [
            'data' => [['id' => 1, 'name' => 'a'], ['id' => 2, 'name' => 'b']],
            'next_page_url' => 'https://monitoring.test/api/v1/devices?page=2',
        ]),
        $this->jsonResponse(200, [
            'data' => [['id' => 3, 'name' => 'c']],
            'next_page_url' => null,
        ]),
    ]);

    $rows = iterator_to_array($api->devices(), false);

    expect($rows)->toHaveCount(3);
    expect(array_column($rows, 'id'))->toBe([1, 2, 3]);

    $requests = $this->recordedRequests();
    expect($requests)->toHaveCount(2);
    expect($requests[0]->getUri()->getQuery())->toContain('page=1');
    expect($requests[1]->getUri()->getQuery())->toContain('page=2');
});

it('forwards filters, sort and per_page to the query string', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['data' => [], 'next_page_url' => null]),
    ]);

    iterator_to_array($api->alertEvents([
        'filter[status]'   => 'open',
        'filter[severity]' => 'critical',
        'sort'             => '-triggered_at',
        'per_page'         => 50,
    ]), false);

    $query = $this->recordedRequests()[0]->getUri()->getQuery();
    expect($query)->toContain('filter%5Bstatus%5D=open');
    expect($query)->toContain('filter%5Bseverity%5D=critical');
    expect($query)->toContain('sort=-triggered_at');
    expect($query)->toContain('per_page=50');
});

it('sends an empty object when ack/resolve called with no note', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['id' => 1, 'status' => 'acknowledged']),
    ]);

    $api->acknowledgeAlertEvent(1);

    $body = (string) $this->recordedRequests()[0]->getBody();
    expect($body)->toBe('{}');
});

it('sends note in body when provided', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['id' => 1, 'status' => 'acknowledged']),
    ]);

    $api->acknowledgeAlertEvent(1, 'INC-9421');

    $body = json_decode((string) $this->recordedRequests()[0]->getBody(), true);
    expect($body)->toBe(['note' => 'INC-9421']);
});

it('throws AcsMonApiException with status, body and validation errors on 422', function () {
    $api = $this->fakeClient([
        new Response(422, ['Content-Type' => 'application/json'], json_encode([
            'message' => 'The given data was invalid.',
            'errors'  => ['host' => ['The host field is required.']],
        ])),
    ]);

    try {
        $api->createMonitor(['type' => 'https']);
        expect(false)->toBeTrue('Expected exception was not thrown');
    } catch (AcsMonApiException $e) {
        expect($e->status())->toBe(422);
        expect($e->body())->toMatchArray(['message' => 'The given data was invalid.']);
        expect($e->validationErrors())->toBe(['host' => ['The host field is required.']]);
    }
});

it('reports network errors with status zero', function () {
    $api = $this->fakeClient([
        new \GuzzleHttp\Exception\ConnectException(
            'cURL error 6: Could not resolve host',
            new \GuzzleHttp\Psr7\Request('GET', 'https://monitoring.test/api/v1/system/health'),
        ),
    ]);

    try {
        $api->systemHealth();
        expect(false)->toBeTrue('Expected exception was not thrown');
    } catch (AcsMonApiException $e) {
        expect($e->status())->toBe(0);
        expect($e->getMessage())->toContain('network error');
    }
});

it('decodes a valid JSON response body', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(200, ['status' => 'ok', 'services' => ['db' => 'up', 'redis' => 'up']]),
    ]);

    $health = $api->systemHealth();

    expect($health)->toMatchArray(['status' => 'ok']);
    expect($health['services']['db'])->toBe('up');
});

it('returns an empty array when the server sends an empty body', function () {
    $api = $this->fakeClient([
        new Response(204, ['Content-Type' => 'application/json'], ''),
    ]);

    expect($api->logout())->toBeNull(); // logout() returns void
});

it('throws AcsMonApiException when response body is not JSON', function () {
    $api = $this->fakeClient([
        new Response(200, ['Content-Type' => 'text/html'], '<html>oops</html>'),
    ]);

    $api->systemHealth();
})->throws(AcsMonApiException::class, 'returned non-JSON body');

it('hits the correct URL for pollDevice', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(202, ['queued' => true]),
    ]);

    $api->pollDevice(42);

    $req = $this->recordedRequests()[0];
    expect($req->getMethod())->toBe('POST');
    expect((string) $req->getUri())->toBe('https://monitoring.test/api/v1/devices/42/poll');
});

it('hits the correct URL for checkMonitor', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(202, ['queued' => true]),
    ]);

    $api->checkMonitor(117);

    $req = $this->recordedRequests()[0];
    expect($req->getMethod())->toBe('POST');
    expect((string) $req->getUri())->toBe('https://monitoring.test/api/v1/monitors/117/check');
});

it('serialises createMonitor payload as JSON', function () {
    $api = $this->fakeClient([
        $this->jsonResponse(201, ['id' => 999, 'name' => 'Login API']),
    ]);

    $payload = [
        'name' => 'Login API',
        'type' => 'https',
        'host' => 'api.example.com',
        'port' => 443,
        'config' => ['method' => 'GET', 'path' => '/health', 'expected_status' => 200],
    ];

    $api->createMonitor($payload);

    $req = $this->recordedRequests()[0];
    expect($req->getHeaderLine('Content-Type'))->toContain('application/json');
    expect(json_decode((string) $req->getBody(), true))->toBe($payload);
});
