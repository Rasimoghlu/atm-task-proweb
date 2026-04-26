<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    abstract public function statusCode(): int;

    abstract public function errorCode(): string;
}
