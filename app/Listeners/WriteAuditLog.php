<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\AuditEvent;
use App\Models\AuditLog;

final class WriteAuditLog
{
    public function handle(AuditEvent $event): void
    {
        AuditLog::query()->create([
            'user_id' => $event->userId,
            'action' => $event->action,
            'auditable_type' => $event->auditableType,
            'auditable_id' => $event->auditableId,
            'old_values' => $event->oldValues,
            'new_values' => $event->newValues,
            'ip_address' => $event->ipAddress,
            'user_agent' => $event->userAgent,
            'created_at' => now(),
        ]);
    }
}
