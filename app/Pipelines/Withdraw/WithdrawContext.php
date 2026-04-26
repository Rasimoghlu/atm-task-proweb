<?php

declare(strict_types=1);

namespace App\Pipelines\Withdraw;

use App\DTO\V1\WithdrawDTO;
use App\Models\Account;
use App\Models\Atm;
use App\Models\Transaction;

final class WithdrawContext
{
    public ?Account $account = null;

    public ?Atm $atm = null;

    /** @var list<\App\Services\Withdraw\BanknoteAllocation> */
    public array $allocation = [];

    public ?Transaction $transaction = null;

    public ?Transaction $replayedTransaction = null;

    public function __construct(public readonly WithdrawDTO $input) {}

    public function isReplay(): bool
    {
        return $this->replayedTransaction !== null;
    }
}
