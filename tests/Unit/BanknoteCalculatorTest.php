<?php

declare(strict_types=1);

use App\Services\Withdraw\BanknoteAllocation;
use App\Services\Withdraw\BanknoteCalculatorService;
use App\Services\Withdraw\DenominationStock;

function fullAznStocks(int $perDenomination = 50): array
{
    return [
        new DenominationStock(1, 200, $perDenomination),
        new DenominationStock(2, 100, $perDenomination),
        new DenominationStock(3, 50, $perDenomination),
        new DenominationStock(4, 20, $perDenomination),
        new DenominationStock(5, 10, $perDenomination),
        new DenominationStock(6, 5, $perDenomination),
    ];
}

function totalsByValue(array $allocations): array
{
    $out = [];
    foreach ($allocations as $a) {
        $out[$a->value] = $a->count;
    }
    ksort($out);
    return $out;
}

it('matches the PDF example: 125 AZN → 100×1, 20×1, 5×1', function () {
    $svc = new BanknoteCalculatorService();
    $result = $svc->calculate(fullAznStocks(), 125);

    expect($result)->toHaveCount(3);
    expect(totalsByValue($result))->toBe([5 => 1, 20 => 1, 100 => 1]);
});

it('returns null when no combination is possible', function () {
    $svc = new BanknoteCalculatorService();
    $stocks = [
        new DenominationStock(4, 20, 1),
        new DenominationStock(6, 5, 1),
    ];

    expect($svc->calculate($stocks, 30))->toBeNull();
});

it('finds non-greedy answer when greedy would fail (60 AZN with only 10s)', function () {
    $svc = new BanknoteCalculatorService();
    $stocks = [
        new DenominationStock(2, 100, 0),
        new DenominationStock(3, 50, 0),
        new DenominationStock(4, 20, 0),
        new DenominationStock(5, 10, 6),
        new DenominationStock(6, 5, 0),
    ];

    $result = $svc->calculate($stocks, 60);
    expect($result)->toHaveCount(1);
    expect($result[0]->value)->toBe(10)->and($result[0]->count)->toBe(6);
});

it('returns minimum count for 35 AZN', function () {
    $svc = new BanknoteCalculatorService();
    $result = $svc->calculate(fullAznStocks(), 35);

    expect(array_sum(array_map(fn (BanknoteAllocation $a) => $a->count, $result)))->toBe(3);
    expect(totalsByValue($result))->toBe([5 => 1, 10 => 1, 20 => 1]);
});

it('returns null for non-positive amount', function () {
    $svc = new BanknoteCalculatorService();
    expect($svc->calculate(fullAznStocks(), 0))->toBeNull();
    expect($svc->calculate(fullAznStocks(), -10))->toBeNull();
});

it('handles tight stock that forces multiple smaller notes', function () {
    $svc = new BanknoteCalculatorService();
    $stocks = [
        new DenominationStock(4, 20, 1),
        new DenominationStock(5, 10, 1),
        new DenominationStock(6, 5, 4),
    ];

    $result = $svc->calculate($stocks, 40);
    expect($result)->not->toBeNull();
    $sum = array_sum(array_map(fn (BanknoteAllocation $a) => $a->value * $a->count, $result));
    expect($sum)->toBe(40);
});
