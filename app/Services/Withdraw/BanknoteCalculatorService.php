<?php

declare(strict_types=1);

namespace App\Services\Withdraw;

final class BanknoteCalculatorService
{
    /**
     * @param  list<DenominationStock>  $stocks
     * @return list<BanknoteAllocation>|null
     */
    public function calculate(array $stocks, int $amount): ?array
    {
        if ($amount <= 0 || $stocks === []) {
            return null;
        }

        $stocks = array_values(array_filter($stocks, static fn (DenominationStock $s): bool => $s->stock > 0 && $s->value > 0));

        if ($stocks === []) {
            return null;
        }

        usort($stocks, static fn (DenominationStock $a, DenominationStock $b): int => $b->value <=> $a->value);

        $denomCount = count($stocks);
        $infinity = PHP_INT_MAX;

        $dp = array_fill(0, $amount + 1, $infinity);
        $dp[0] = 0;

        $usage = [];
        for ($i = 0; $i < $denomCount; $i++) {
            $usage[$i] = array_fill(0, $amount + 1, 0);
        }

        for ($i = 0; $i < $denomCount; $i++) {
            $value = $stocks[$i]->value;
            $stockLeft = $stocks[$i]->stock;
            $previous = $dp;

            for ($a = $value; $a <= $amount; $a++) {
                $maxK = min($stockLeft, intdiv($a, $value));

                for ($k = 1; $k <= $maxK; $k++) {
                    $prevAmount = $a - $k * $value;
                    if ($previous[$prevAmount] === $infinity) {
                        continue;
                    }

                    $candidate = $previous[$prevAmount] + $k;
                    if ($candidate < $dp[$a]) {
                        $dp[$a] = $candidate;
                        $usage[$i][$a] = $k;
                    }
                }
            }
        }

        if ($dp[$amount] === $infinity) {
            return null;
        }

        $result = [];
        $remaining = $amount;

        for ($i = $denomCount - 1; $i >= 0; $i--) {
            $k = $usage[$i][$remaining];
            if ($k > 0) {
                $result[] = new BanknoteAllocation(
                    denominationId: $stocks[$i]->denominationId,
                    value: $stocks[$i]->value,
                    count: $k,
                );
                $remaining -= $k * $stocks[$i]->value;
            }
        }

        return $result;
    }
}
