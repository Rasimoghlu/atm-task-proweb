<?php

declare(strict_types=1);

namespace App\DTO\V1;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Http\Request;

final readonly class ListTransactionsDTO
{
    public function __construct(
        public int $userId,
        public bool $isAdmin,
        public ?int $accountId,
        public ?TransactionType $type,
        public ?TransactionStatus $status,
        public ?string $from,
        public ?string $to,
        public int $perPage,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $user = $request->user();

        return new self(
            userId: (int) $user->id,
            isAdmin: $user->isAdmin(),
            accountId: $request->filled('account_id') ? (int) $request->integer('account_id') : null,
            type: $request->filled('type') ? TransactionType::from((string) $request->string('type')) : null,
            status: $request->filled('status') ? TransactionStatus::from((string) $request->string('status')) : null,
            from: $request->filled('from') ? (string) $request->string('from') : null,
            to: $request->filled('to') ? (string) $request->string('to') : null,
            perPage: min(100, max(1, (int) $request->integer('per_page', 20))),
        );
    }
}
