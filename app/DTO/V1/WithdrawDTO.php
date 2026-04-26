<?php

declare(strict_types=1);

namespace App\DTO\V1;

use Illuminate\Http\Request;

final readonly class WithdrawDTO
{
    public function __construct(
        public int $userId,
        public int $accountId,
        public int $atmId,
        public float $amount,
        public ?string $idempotencyKey,
        public ?string $ipAddress,
        public ?string $userAgent,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            userId: (int) $request->user()->id,
            accountId: (int) $request->integer('account_id'),
            atmId: (int) $request->integer('atm_id'),
            amount: (float) $request->input('amount'),
            idempotencyKey: $request->header('Idempotency-Key'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );
    }
}
