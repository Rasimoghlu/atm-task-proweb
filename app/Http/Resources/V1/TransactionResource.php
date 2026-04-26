<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'amount' => (float) $this->amount,
            'account_id' => $this->account_id,
            'atm_id' => $this->atm_id,
            'currency' => $this->whenLoaded('currency', fn () => $this->currency->code->value),
            'breakdowns' => $this->whenLoaded('breakdowns', fn () => $this->breakdowns->map(fn ($b) => [
                'denomination' => (int) $b->denomination?->value,
                'count' => $b->count,
            ])->values()),
            'created_by' => $this->created_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
