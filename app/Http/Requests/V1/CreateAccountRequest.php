<?php

declare(strict_types=1);

namespace App\Http\Requests\V1;

use App\Enums\CurrencyCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class CreateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'currency' => ['required', new Enum(CurrencyCode::class)],
            'initial_balance' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $exists = $this->user()->accounts()
                ->whereHas('currency', fn ($q) => $q->where('code', $this->string('currency')))
                ->exists();

            if ($exists) {
                $v->errors()->add('currency', 'Account for this currency already exists.');
            }
        });
    }
}
