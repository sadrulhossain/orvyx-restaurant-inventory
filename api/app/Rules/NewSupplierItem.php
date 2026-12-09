<?php

namespace App\Rules;

use App\Models\SupplierItem;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** CSV import: a supplier lists an item once, both in the database and in the file. Reuse one instance for all rows. */
class NewSupplierItem implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, true> */
    private array $seen = [];

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $supplier = (string) ($this->data['supplier'] ?? '');
        $key = $supplier."\n".$value;

        $listed = isset($this->seen[$key]) || SupplierItem::query()
            ->whereRelation('supplier', 'name', $supplier)->whereRelation('item', 'code', (string) $value)->exists();

        if ($listed) {
            $fail('This supplier already lists this item.');
        }

        $this->seen[$key] = true;
    }
}
