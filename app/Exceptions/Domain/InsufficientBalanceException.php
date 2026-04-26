<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class InsufficientBalanceException extends DomainException
{
    public function __construct(string $message = 'Insufficient account balance.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'INSUFFICIENT_BALANCE';
    }
}
