<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class AtmInactiveException extends DomainException
{
    public function __construct(string $message = 'ATM is not active.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ATM_INACTIVE';
    }
}
