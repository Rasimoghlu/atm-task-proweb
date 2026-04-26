<?php

declare(strict_types=1);

namespace App\DTO\V1;

use App\Enums\CurrencyCode;
use Illuminate\Http\Request;

final readonly class CreateAccountDTO
{
    public function __construct(
        public int $userId,
        public CurrencyCode $currency,
        public float $initialBalance,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            userId: (int) $request->user()->id,
            currency: CurrencyCode::from((string) $request->string('currency')),
            initialBalance: (float) $request->input('initial_balance', 0),
        );
    }
}
