<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Atm;
use App\Models\AtmCassette;
use App\Models\Denomination;
use Illuminate\Database\Seeder;

class AtmSeeder extends Seeder
{
    private const DEFAULT_STOCK = 50;

    public function run(): void
    {
        $atm = Atm::query()->updateOrCreate(
            ['code' => 'ATM-001'],
            [
                'name' => 'Main Branch ATM',
                'location' => 'Baku, Nizami str. 1',
                'is_active' => true,
            ],
        );

        Denomination::query()->each(function (Denomination $denomination) use ($atm): void {
            AtmCassette::query()->updateOrCreate(
                ['atm_id' => $atm->id, 'denomination_id' => $denomination->id],
                ['count' => self::DEFAULT_STOCK],
            );
        });
    }
}
