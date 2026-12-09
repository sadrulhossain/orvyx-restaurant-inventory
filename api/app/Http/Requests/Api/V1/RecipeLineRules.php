<?php

namespace App\Http\Requests\Api\V1;

final class RecipeLineRules
{
    /** @return array<string, mixed> */
    public static function rules(bool $some = false): array
    {
        $prefix = $some ? ['sometimes'] : [];

        return [
            'quantity' => [...$prefix, 'required', 'decimal:0,4', 'gt:0', 'max:999999999'],
            // Under 100: a line cannot lose everything it needs.
            'trim_loss_percent' => ['sometimes', 'nullable', 'decimal:0,2', 'gte:0', 'lt:100'],
        ];
    }
}
