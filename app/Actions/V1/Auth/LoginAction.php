<?php

declare(strict_types=1);

namespace App\Actions\V1\Auth;

use App\DTO\V1\LoginDTO;
use App\Enums\AuditAction;
use App\Events\AuditEvent;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

final class LoginAction
{
    public function handle(LoginDTO $dto, ?string $ip = null, ?string $userAgent = null): array
    {
        $user = User::query()->where('email', $dto->email)->first();

        if ($user === null || ! Hash::check($dto->password, $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        $token = $user->createToken($dto->deviceName)->plainTextToken;

        event(new AuditEvent(
            userId: $user->id,
            action: AuditAction::UserLoggedIn,
            auditableType: $user::class,
            auditableId: $user->id,
            ipAddress: $ip,
            userAgent: $userAgent,
        ));

        return ['user' => $user, 'token' => $token];
    }
}
