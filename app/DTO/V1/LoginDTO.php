<?php

declare(strict_types=1);

namespace App\DTO\V1;

use Illuminate\Http\Request;

final readonly class LoginDTO
{
    public function __construct(
        public string $email,
        public string $password,
        public string $deviceName,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            email: (string) $request->string('email'),
            password: (string) $request->string('password'),
            deviceName: (string) $request->string('device_name', 'api'),
        );
    }
}
