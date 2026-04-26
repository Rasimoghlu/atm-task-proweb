<?php

declare(strict_types=1);

namespace App\Actions\V1\Account;

use App\DTO\V1\CreateAccountDTO;
use App\Enums\AuditAction;
use App\Events\AuditEvent;
use App\Models\Account;
use App\Models\Currency;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateAccountAction
{
    public function handle(CreateAccountDTO $dto, ?string $ip = null, ?string $userAgent = null): Account
    {
        return DB::transaction(function () use ($dto, $ip, $userAgent): Account {
            $currency = Currency::query()->where('code', $dto->currency->value)->first();

            if ($currency === null) {
                throw (new ModelNotFoundException())->setModel(Currency::class);
            }

            $account = Account::query()->create([
                'user_id' => $dto->userId,
                'currency_id' => $currency->id,
                'account_number' => strtoupper(Str::random(12)),
                'balance' => $dto->initialBalance,
            ]);

            event(new AuditEvent(
                userId: $dto->userId,
                action: AuditAction::AccountCreated,
                auditableType: $account::class,
                auditableId: $account->id,
                newValues: [
                    'currency' => $dto->currency->value,
                    'initial_balance' => $dto->initialBalance,
                ],
                ipAddress: $ip,
                userAgent: $userAgent,
            ));

            return $account->load('currency');
        });
    }
}
