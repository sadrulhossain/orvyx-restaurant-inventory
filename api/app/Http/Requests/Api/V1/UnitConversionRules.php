<?php

namespace App\Http\Requests\Api\V1;

use App\Models\UnitConversion;
use Closure;
use Illuminate\Validation\Validator;

final class UnitConversionRules
{
    public const FACTOR = ['required', 'decimal:0,6', 'gt:0', 'max:999999999'];

    /** One conversion per pair of units, whichever way round. */
    public static function onePerPair(int $from, int $to, ?UnitConversion $except = null): Closure
    {
        return function (Validator $validator) use ($from, $to, $except): void {
            $taken = UnitConversion::query()
                ->when($except, fn ($q) => $q->whereKeyNot($except->getKey()))
                ->where(fn ($q) => $q->where(['from_unit_id' => $from, 'to_unit_id' => $to])->orWhere(fn ($r) => $r->where(['from_unit_id' => $to, 'to_unit_id' => $from])))
                ->exists();

            if ($taken) {
                $validator->errors()->add('to_unit_id', 'These two units already have a conversion.');
            }
        };
    }
}
