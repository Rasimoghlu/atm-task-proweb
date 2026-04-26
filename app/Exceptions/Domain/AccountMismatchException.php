<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

final class AccountMismatchException extends DomainException
{
    public function __construct(string $message = 'The account does not belong to the authenticated user.')
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'ACCOUNT_MISMATCH';
    }
}
