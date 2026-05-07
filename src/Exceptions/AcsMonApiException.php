<?php

declare(strict_types=1);

namespace AcsMon\Laravel\Exceptions;

use RuntimeException;
use Throwable;

class AcsMonApiException extends RuntimeException
{
    /**
     * @param int                          $status HTTP status code, or 0 for network errors
     * @param array<string, mixed>|null    $body   Decoded JSON error body if any
     */
    public function __construct(
        string $message,
        private readonly int $status,
        private readonly ?array $body = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, mixed>|null */
    public function body(): ?array
    {
        return $this->body;
    }

    /** @return array<string, array<int, string>>|null */
    public function validationErrors(): ?array
    {
        return is_array($this->body['errors'] ?? null) ? $this->body['errors'] : null;
    }
}
