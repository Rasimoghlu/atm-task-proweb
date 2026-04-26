<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class IdempotencyConflictException extends DomainException
{
    public function __construct(string $message = 'Idempotency key conflict: a different request with the same key is in progress.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'IDEMPOTENCY_CONFLICT';
    }
}
