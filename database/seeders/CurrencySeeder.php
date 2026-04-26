<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CurrencyCode;
use App\Models\Currency;
use App\Models\Denomination;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            CurrencyCode::AZN->value => 'Azerbaijani Manat',
            CurrencyCode::USD->value => 'United States Dollar',
        ];

        foreach (CurrencyCode::cases() as $code) {
            $currency = Currency::query()->updateOrCreate(
                ['code' => $code->value],
                ['name' => $names[$code->value]],
            );

            foreach ($code->denominations() as $value) {
                Denomination::query()->updateOrCreate(
                    ['currency_id' => $currency->id, 'value' => $value],
                    [],
                );
            }
        }
    }
}
