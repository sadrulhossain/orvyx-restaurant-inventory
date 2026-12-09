<?php

namespace App\Rules;

use App\Support\ItemUnits;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A factor must be 1 between equal units, and may be left out only when a unit conversion is known. */
class ItemFactor implements DataAwareRule, ValidationRule
{
    /** Runs for a blank value too. */
    public bool $implicit = true;

    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param  string  $from  input holding the unit counted from
     * @param  string  $to  input holding the unit counted in
     * @param  array<string, int>|null  $ids  unit symbol => id, when the inputs hold symbols (CSV)
     */
    public function __construct(private string $from, private string $to, private ?array $ids = null) {}

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $from = $this->unit($this->from);
        $to = $this->unit($this->to);

        // Bad units or a bad number are reported by their own rules.
        if ($from === null || $to === null || ($value !== null && $value !== '' && ! is_numeric($value))) {
            return;
        }

        if (ItemUnits::factor($from, $to, $value === null || $value === '' ? null : (string) $value) === null) {
            $fail($from === $to ? 'Must be 1 when both units are the same.' : 'No conversion is known between these units; enter the factor.');
        }
    }

    private function unit(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        if ($this->ids !== null) {
            return $this->ids[(string) $value] ?? null;
        }

        return is_numeric($value) ? (int) $value : null;
    }
}
