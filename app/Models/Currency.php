<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CurrencyCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name'])]
class Currency extends Model
{
    protected function casts(): array
    {
        return [
            'code' => CurrencyCode::class,
        ];
    }

    public function denominations(): HasMany
    {
        return $this->hasMany(Denomination::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }
}
