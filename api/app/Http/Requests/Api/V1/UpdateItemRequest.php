<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Item;
use App\Support\ItemUnits;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Item::class) ?? false;
    }

    /** Units not sent stay as they are; a factor not sent stays only while its two units do. */
    protected function prepareForValidation(): void
    {
        $current = $this->item()->units;

        if ($current === null) {
            return;
        }

        foreach (['purchase_unit_id', 'stock_unit_id', 'recipe_unit_id'] as $field) {
            if (! $this->exists($field)) {
                $this->merge([$field => $current->{$field}]);
            }
        }

        foreach (ItemUnits::PAIRS as $factor => [$from, $to]) {
            if (! $this->exists($factor) && (int) $this->input($from) === $current->{$from} && (int) $this->input($to) === $current->{$to}) {
                $this->merge([$factor => $current->{$factor}]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ItemRules::rules($this->item());
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $current = $this->item()->units;

            if ($validator->errors()->isNotEmpty() || $current === null || ! $this->item()->unitsLocked()) {
                return;
            }

            foreach (ItemUnits::FIELDS as $field) {
                $new = $this->input($field);

                if (isset(ItemUnits::PAIRS[$field])) {
                    [$from, $to] = ItemUnits::PAIRS[$field];
                    $new = ItemUnits::factor((int) $this->input($from), (int) $this->input($to), $new === null ? null : (string) $new);
                }

                if (! BigDecimal::of((string) $new)->isEqualTo((string) $current->{$field})) {
                    $validator->errors()->add($field, 'Cannot change: records already use this item\'s units.');
                }
            }
        }];
    }

    private function item(): Item
    {
        /** @var Item */
        return $this->route('item');
    }
}
