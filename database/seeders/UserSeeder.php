<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Account;
use App\Models\Currency;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@atm.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
            ],
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'customer@atm.test'],
            [
                'name' => 'Test Customer',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer,
            ],
        );

        Currency::query()->each(function (Currency $currency) use ($admin, $customer): void {
            foreach ([$admin, $customer] as $user) {
                Account::query()->updateOrCreate(
                    ['user_id' => $user->id, 'currency_id' => $currency->id],
                    [
                        'account_number' => strtoupper(Str::random(12)),
                        'balance' => 1000.00,
                    ],
                );
            }
        });
    }
}
