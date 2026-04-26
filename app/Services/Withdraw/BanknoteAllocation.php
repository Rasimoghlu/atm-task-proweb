<?php

declare(strict_types=1);

namespace App\Services\Withdraw;

final readonly class BanknoteAllocation
{
    public function __construct(
        public int $denominationId,
        public int $value,
        public int $count,
    ) {}

    public function subtotal(): int
    {
        return $this->value * $this->count;
    }
}
