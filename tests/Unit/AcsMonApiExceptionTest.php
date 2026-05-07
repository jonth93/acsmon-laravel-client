<?php

declare(strict_types=1);

use AcsMon\Laravel\Exceptions\AcsMonApiException;

it('exposes status, body and validation errors', function () {
    $exc = new AcsMonApiException(
        message: 'boom',
        status: 422,
        body: [
            'message' => 'Invalid',
            'errors' => ['email' => ['The email field is required.']],
        ],
    );

    expect($exc->status())->toBe(422);
    expect($exc->getCode())->toBe(422);
    expect($exc->body())->toMatchArray(['message' => 'Invalid']);
    expect($exc->validationErrors())->toBe(['email' => ['The email field is required.']]);
});

it('returns null validation errors when the body has none', function () {
    $exc = new AcsMonApiException('boom', 500, ['message' => 'Server error']);

    expect($exc->validationErrors())->toBeNull();
});

it('returns null validation errors when the body is null', function () {
    $exc = new AcsMonApiException('network down', 0);

    expect($exc->status())->toBe(0);
    expect($exc->body())->toBeNull();
    expect($exc->validationErrors())->toBeNull();
});

it('preserves a previous throwable', function () {
    $previous = new RuntimeException('underlying');
    $exc = new AcsMonApiException('wrapped', 500, null, $previous);

    expect($exc->getPrevious())->toBe($previous);
});
