<?php

declare(strict_types=1);

namespace App\Actions\V1\Auth;

use App\Enums\AuditAction;
use App\Events\AuditEvent;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final class LogoutAction
{
    public function handle(User $user, PersonalAccessToken $token, ?string $ip = null, ?string $userAgent = null): void
    {
        $token->delete();

        event(new AuditEvent(
            userId: $user->id,
            action: AuditAction::UserLoggedOut,
            auditableType: $user::class,
            auditableId: $user->id,
            ipAddress: $ip,
            userAgent: $userAgent,
        ));
    }
}
