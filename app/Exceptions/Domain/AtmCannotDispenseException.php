<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class AtmCannotDispenseException extends DomainException
{
    public function __construct(string $message = 'ATM cannot dispense the requested amount with available banknotes.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ATM_CANNOT_DISPENSE';
    }
}
