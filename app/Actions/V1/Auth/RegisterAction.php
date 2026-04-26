<?php

declare(strict_types=1);

namespace App\Actions\V1\Auth;

use App\DTO\V1\RegisterDTO;
use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Events\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class RegisterAction
{
    public function handle(RegisterDTO $dto, ?string $ip = null, ?string $userAgent = null): array
    {
        return DB::transaction(function () use ($dto, $ip, $userAgent): array {
            $user = User::query()->create([
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
                'role' => UserRole::Customer,
            ]);

            $token = $user->createToken('api')->plainTextToken;

            event(new AuditEvent(
                userId: $user->id,
                action: AuditAction::UserRegistered,
                auditableType: $user::class,
                auditableId: $user->id,
                newValues: ['email' => $user->email, 'role' => $user->role->value],
                ipAddress: $ip,
                userAgent: $userAgent,
            ));

            return ['user' => $user, 'token' => $token];
        });
    }
}
