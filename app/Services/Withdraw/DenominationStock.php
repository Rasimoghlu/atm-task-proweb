<?php

declare(strict_types=1);

namespace App\Services\Withdraw;

final readonly class DenominationStock
{
    public function __construct(
        public int $denominationId,
        public int $value,
        public int $stock,
    ) {}
}
