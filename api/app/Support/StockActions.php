<?php

namespace App\Support;

use App\Models\Adjustment;
use App\Models\IssueRequest;
use App\Models\Lot;
use App\Models\PrepRun;
use App\Models\Recipe;
use App\Models\StockEntry;
use App\Models\Transfer;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

/** What moves stock, one method each. Call them inside a transaction: every one writes ledger entries or none. */
final class StockActions
{
    /**
     * Paisa value of the entries taken out.
     *
     * @param  list<StockEntry>  $entries
     */
    public static function value(array $entries): int
    {
        return RecipeCosting::paisa(array_reduce(
            $entries,
            fn (BigDecimal $sum, StockEntry $e) => $sum->plus(BigDecimal::of((string) $e->quantity)->abs()->multipliedBy((string) $e->unit_cost)),
            BigDecimal::zero(),
        ));
    }

    /** Send: every line leaves the source area, lot by lot. */
    public static function send(Transfer $transfer, ?User $by): void
    {
        $on = Purchasing::today();

        foreach ($transfer->lines as $line) {
            Stock::take('transfer', $line->item_id, $transfer->from_area_id, (string) $line->quantity, $on, $by, $line->lot_id, $transfer, $transfer->id, 'lines');
        }

        $transfer->forceFill(['status' => 'sent', 'sent_on' => $on])->save();
    }

    /** Receive: what left the source arrives in the destination, same lots and costs. */
    public static function receiveTransfer(Transfer $transfer, ?User $by): void
    {
        $on = Purchasing::today();

        foreach (StockEntry::query()->where('transfer_id', $transfer->id)->where('quantity', '<', 0)->orderBy('id')->get() as $out) {
            Stock::post('transfer', $out->item_id, $transfer->to_area_id, (string) BigDecimal::of((string) $out->quantity)->negated(), $out->lot_id, (string) $out->unit_cost, $on, $by, $transfer, $transfer->id);
        }

        $transfer->forceFill(['status' => 'received', 'received_on' => $on])->save();
    }

    /** Issue an approved request to the kitchen from its storage area. */
    public static function issue(IssueRequest $request, ?User $by): void
    {
        $on = Purchasing::today();

        foreach ($request->lines as $line) {
            Stock::take('issue', $line->item_id, $request->storage_area_id, (string) $line->quantity, $on, $by, null, $request, null, 'lines');
        }

        $request->forceFill(['status' => 'issued', 'issued_on' => $on])->save();
    }

    /**
     * Make a sub-recipe: its ingredients (with trim loss) leave the area and the made item arrives as a new lot
     * costed from what was used. `batches` is how many times the recipe was made.
     */
    public static function prep(PrepRun $run, Recipe $recipe, ?User $by): void
    {
        $scale = (int) config('inventory.costing.scale');
        $cost = BigDecimal::zero();

        foreach ($recipe->lines()->with('item.units')->get() as $line) {
            $units = $line->item->units;

            if ($units === null) {
                throw ValidationException::withMessages(['recipe_id' => ["{$line->item->name} has no units."]]);
            }

            $kept = BigDecimal::one()->minus(BigDecimal::of((string) $line->trim_loss_percent)->dividedBy(100, $scale, RoundingMode::HalfUp));
            $quantity = BigDecimal::of((string) $run->batches)->multipliedBy((string) $line->quantity)
                ->dividedBy($kept, $scale, RoundingMode::HalfUp)
                ->dividedBy((string) $units->recipe_per_stock, 4, RoundingMode::HalfUp);

            if ($quantity->isZero()) {
                continue;
            }

            $entries = Stock::take('prep_input', $line->item_id, $run->storage_area_id, (string) $quantity, (string) $run->prepared_on, $by, null, $run, null, 'batches');

            foreach ($entries as $entry) {
                $cost = $cost->plus(BigDecimal::of((string) $entry->quantity)->abs()->multipliedBy((string) $entry->unit_cost));
            }
        }

        $made = $recipe->outputItem()->with('units')->firstOrFail();
        $output = BigDecimal::of((string) $run->batches)->multipliedBy((string) $recipe->yield_quantity)
            ->dividedBy((string) $made->units->recipe_per_stock, 4, RoundingMode::HalfUp);

        if ($output->isZero()) {
            throw ValidationException::withMessages(['batches' => ['Nothing would be made.']]);
        }

        $each = $cost->dividedBy($output, $scale, RoundingMode::HalfUp);
        $entry = Stock::receive('prep_output', $made->id, $run->storage_area_id, (string) $output, (string) $each, (string) $run->prepared_on, $by, sprintf('PRP-%06d', $run->id), $run->expiry_on, $run);
        $run->forceFill(['output_quantity' => (string) $output, 'lot_id' => $entry->lot_id])->save();
    }

    /** Approve an adjustment: a gain makes a lot (or adds to one), a loss takes stock out. */
    public static function adjust(Adjustment $adjustment, ?User $by): void
    {
        $quantity = BigDecimal::of((string) $adjustment->quantity);
        $on = (string) $adjustment->adjusted_on;

        if ($quantity->isNegative()) {
            Stock::take('adjustment', $adjustment->item_id, $adjustment->storage_area_id, (string) $quantity->abs(), $on, $by, $adjustment->lot_id, $adjustment, null, 'quantity', $adjustment->reason);

            return;
        }

        $lot = $adjustment->lot_id === null ? null : Lot::query()->find($adjustment->lot_id);
        $cost = $lot !== null ? (string) $lot->unit_cost : (string) (Stock::averageCost($adjustment->item_id) ?? '0');

        if ($lot !== null) {
            Stock::post('adjustment', $adjustment->item_id, $adjustment->storage_area_id, (string) $quantity, $lot->id, $cost, $on, $by, $adjustment, null, $adjustment->reason);

            return;
        }

        Stock::receive('adjustment', $adjustment->item_id, $adjustment->storage_area_id, (string) $quantity, $cost, $on, $by, sprintf('ADJ-%06d', $adjustment->id), null, $adjustment);
    }
}
