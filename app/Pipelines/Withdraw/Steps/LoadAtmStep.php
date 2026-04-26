<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Exceptions\Domain\AtmInactiveException;
use App\Models\Atm;
use App\Pipelines\Withdraw\WithdrawContext;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class LoadAtmStep
{
    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $atm = Atm::query()->find($context->input->atmId);

        if ($atm === null) {
            throw (new ModelNotFoundException())->setModel(Atm::class);
        }

        if (! $atm->is_active) {
            throw new AtmInactiveException();
        }

        $context->atm = $atm;

        return $next($context);
    }
}
