<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class InvalidAmountException extends DomainException
{
    public function __construct(string $message = 'Withdrawal amount is invalid for this currency denominations.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'INVALID_AMOUNT';
    }
}
