<?php

declare(strict_types=1);

namespace App\Enums;

enum CurrencyCode: string
{
    case AZN = 'AZN';
    case USD = 'USD';

    public function denominations(): array
    {
        return match ($this) {
            self::AZN => [200, 100, 50, 20, 10, 5],
            self::USD => [100, 50, 20, 10, 5],
        };
    }

    public function smallestDenomination(): int
    {
        return min($this->denominations());
    }
}