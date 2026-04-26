<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\AuditAction;
use Illuminate\Foundation\Events\Dispatchable;

final class AuditEvent
{
    use Dispatchable;

    public function __construct(
        public readonly ?int $userId,
        public readonly AuditAction $action,
        public readonly ?string $auditableType = null,
        public readonly ?int $auditableId = null,
        public readonly ?array $oldValues = null,
        public readonly ?array $newValues = null,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
    ) {}
}
