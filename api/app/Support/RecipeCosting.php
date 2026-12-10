<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Recipe;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;

/**
 * Food cost, always calculated and never stored (config `inventory.costing`). Make one per request: it remembers
 * what it worked out. Cost is exact decimals; a recipe with an item that has no price is reported, not guessed.
 */
final class RecipeCosting
{
    /** The costing of this request, shared by every resource in it. */
    public static function for(Request $request): self
    {
        return $request->attributes->get('costing') ?? tap(new self, fn (self $costing) => $request->attributes->set('costing', $costing));
    }

    /** @var array<int, array{cost: ?BigDecimal, missing: list<string>}> */
    private array $items = [];

    /** @var array<int, array{total: BigDecimal, per_unit: ?BigDecimal, missing: list<string>}> */
    private array $recipes = [];

    /** @var array<int, true> */
    private array $working = [];

    /**
     * Cost of one recipe unit of an item.
     *
     * @return array{cost: ?BigDecimal, missing: list<string>}
     */
    public function item(Item $item): array
    {
        if (isset($this->items[$item->id])) {
            return $this->items[$item->id];
        }

        $made = $item->producedBy;

        if ($made !== null) {
            $recipe = $this->recipe($made);

            return $this->items[$item->id] = ['cost' => $recipe['per_unit'], 'missing' => $recipe['missing']];
        }

        $units = $item->units;
        $average = $units === null ? null : Stock::averageCost($item->id);

        // What is on hand is costed at its average cost; an item with no stock falls back to its cheapest supplier price.
        if ($average !== null) {
            return $this->items[$item->id] = ['cost' => $average->dividedBy((string) $units->recipe_per_stock, $this->scale(), RoundingMode::HalfUp), 'missing' => []];
        }

        $prices = $item->supplierItems()->whereNotNull('last_price_paisa')->whereRelation('supplier', 'active', true)->pluck('last_price_paisa');

        if ($units === null || $prices->isEmpty()) {
            return $this->items[$item->id] = ['cost' => null, 'missing' => [$item->name]];
        }

        $perRecipeUnit = BigDecimal::of($prices->min())
            ->dividedBy((string) $units->stock_per_purchase, $this->scale(), RoundingMode::HalfUp)
            ->dividedBy((string) $units->recipe_per_stock, $this->scale(), RoundingMode::HalfUp);

        return $this->items[$item->id] = ['cost' => $perRecipeUnit, 'missing' => []];
    }

    /**
     * `total` is the cost of the whole yield counting only priced lines; `per_unit` (a portion, or one recipe unit
     * of the made item) is null while anything is unpriced, and `missing` names what.
     *
     * @return array{total: BigDecimal, per_unit: ?BigDecimal, missing: list<string>}
     */
    public function recipe(Recipe $recipe): array
    {
        if (isset($this->recipes[$recipe->id])) {
            return $this->recipes[$recipe->id];
        }

        $total = BigDecimal::zero();
        $missing = [];

        // A loop of sub-recipes is refused on save; if one exists anyway it is reported instead of recursed into.
        if (isset($this->working[$recipe->id])) {
            return ['total' => $total, 'per_unit' => null, 'missing' => [$recipe->name]];
        }

        $this->working[$recipe->id] = true;

        foreach ($recipe->lines()->with(['item.units', 'item.producedBy'])->get() as $line) {
            $cost = $this->item($line->item);

            if ($cost['cost'] === null) {
                array_push($missing, ...$cost['missing']);

                continue;
            }

            $kept = BigDecimal::one()->minus(BigDecimal::of((string) $line->trim_loss_percent)->dividedBy(100, $this->scale(), RoundingMode::HalfUp));
            $gross = BigDecimal::of((string) $line->quantity)->dividedBy($kept, $this->scale(), RoundingMode::HalfUp);
            $total = $total->plus($gross->multipliedBy($cost['cost']));
        }

        unset($this->working[$recipe->id]);
        $missing = array_values(array_unique($missing));
        $perUnit = $missing === [] ? $total->dividedBy((string) $recipe->yield_quantity, $this->scale(), RoundingMode::HalfUp) : null;

        return $this->recipes[$recipe->id] = ['total' => $total, 'per_unit' => $perUnit, 'missing' => $missing];
    }

    /** Whole paisa, rounded half up. */
    public static function paisa(BigDecimal $cost): int
    {
        return $cost->toScale(0, RoundingMode::HalfUp)->toBigInteger()->toInt();
    }

    /** Food cost as a percent of the selling price, two decimals, as text. Null for a free item. */
    public static function percent(int $costPaisa, int $pricePaisa): ?string
    {
        return $pricePaisa === 0 ? null : (string) BigDecimal::of($costPaisa)->multipliedBy(100)->dividedBy($pricePaisa, 2, RoundingMode::HalfUp);
    }

    private function scale(): int
    {
        return (int) config('inventory.costing.scale');
    }
}
