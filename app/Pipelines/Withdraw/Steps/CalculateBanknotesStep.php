<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw\Steps;

use App\Exceptions\Domain\AtmCannotDispenseException;
use App\Models\AtmCassette;
use App\Pipelines\Withdraw\WithdrawContext;
use App\Services\Withdraw\BanknoteCalculatorService;
use App\Services\Withdraw\DenominationStock;
use Closure;

final class CalculateBanknotesStep
{
    public function __construct(private readonly BanknoteCalculatorService $calculator) {}

    public function handle(WithdrawContext $context, Closure $next): WithdrawContext
    {
        $currencyId = $context->account->currency_id;

        $cassettes = AtmCassette::query()
            ->where('atm_id', $context->atm->id)
            ->whereHas('denomination', static fn ($q) => $q->where('currency_id', $currencyId))
            ->with('denomination')
            ->lockForUpdate()
            ->orderBy('denomination_id')
            ->get();

        if ($cassettes->isEmpty()) {
            throw new AtmCannotDispenseException('ATM has no cassettes for this currency.');
        }

        $stocks = $cassettes->map(static fn (AtmCassette $cassette): DenominationStock => new DenominationStock(
            denominationId: (int) $cassette->denomination_id,
            value: (int) $cassette->denomination->value,
            stock: (int) $cassette->count,
        ))->values()->all();

        $allocation = $this->calculator->calculate($stocks, (int) $context->input->amount);

        if ($allocation === null) {
            throw new AtmCannotDispenseException();
        }

        $context->allocation = $allocation;

        return $next($context);
    }
}
