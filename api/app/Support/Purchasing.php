<?php

namespace App\Support;

use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Invoice;
use App\Models\PoLine;
use App\Models\PriceHistory;
use App\Models\PurchaseOrder;
use App\Models\SupplierItem;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/** Purchasing rules in one place: numbering, status flows, receiving and price history. */
final class Purchasing
{
    /** Statuses a person may set by hand; the rest (ordered, received...) are set by the action that causes them. */
    public const MANUAL = [
        'requisition' => ['submitted', 'approved', 'rejected', 'cancelled'],
        'purchase_order' => ['submitted', 'approved', 'draft', 'cancelled', 'closed'],
    ];

    /** Today's business date (Asia/Dhaka). */
    public static function today(): string
    {
        return Carbon::now('Asia/Dhaka')->toDateString();
    }

    /** Give a new document its number (PR-000012) from its own id. */
    public static function number(Model $document, string $prefix): void
    {
        $document->forceFill(['number' => sprintf('%s-%06d', $prefix, $document->getKey())])->save();
    }

    public static function canMove(string $flow, string $from, string $to): bool
    {
        return in_array($to, config("inventory.flows.{$flow}.{$from}", []), true);
    }

    /** The permission needed to move a document to a status: deciding takes `approve`, the rest `update`. */
    public static function movePermission(string $table, Model $document, string $to): string
    {
        $decides = in_array($to, ['approved', 'rejected'], true) || ($to === 'draft' && $document->getAttribute('status') === 'submitted');

        return $table.'.'.($decides ? 'approve' : 'update');
    }

    /**
     * Record a delivery of a purchase order: stock accepted counts against the order, rejected stock does not.
     * Each accepted line is a price paid: it becomes the supplier's last price and a price history row.
     *
     * @param  array<string, mixed>  $data  received_on, notes, lines, invoice
     */
    public static function receive(PurchaseOrder $order, array $data, User $user): Delivery
    {
        return DB::transaction(function () use ($order, $data, $user): Delivery {
            $delivery = new Delivery(['received_on' => $data['received_on'], 'notes' => $data['notes'] ?? null]);
            $delivery->purchase_order_id = $order->id;
            $delivery->received_by = $user->id;
            $delivery->storage_area_id = $data['storage_area_id'];
            $delivery->save();
            self::number($delivery, 'GRN');

            $total = BigDecimal::zero();
            $order->load('lines.item.units');

            foreach ($data['lines'] as $row) {
                $po = $order->lines->firstWhere('id', $row['po_line_id']);
                $price = (int) ($row['unit_price_paisa'] ?? $po->unit_price_paisa);
                $accepted = (string) ($row['quantity_accepted'] ?? '0');
                $line = $delivery->lines()->create([...$row, 'quantity_accepted' => $accepted, 'quantity_rejected' => $row['quantity_rejected'] ?? '0', 'unit_price_paisa' => $price]);

                if (BigDecimal::of($accepted)->isGreaterThan(0)) {
                    $total = $total->plus(BigDecimal::of($accepted)->multipliedBy($price));
                    self::recordPrice($order, $po->item_id, $price, $line->id, $data['received_on']);
                    self::stockIn($delivery, $po, $line, (int) $data['storage_area_id'], $user);
                }
            }

            if (! empty($data['invoice'])) {
                Invoice::query()->create([
                    'supplier_id' => $order->supplier_id,
                    'delivery_id' => $delivery->id,
                    'number' => $data['invoice']['number'],
                    'invoice_date' => $data['invoice']['invoice_date'],
                    'total_paisa' => $total->toScale(0, RoundingMode::HalfUp)->toBigInteger()->toInt(),
                ]);
            }

            $order->update(['status' => self::fullyReceived($order) ? 'received' : 'partly_received']);

            return $delivery->load(['lines', 'invoice']);
        });
    }

    /** Accepted goods enter the ledger as a lot: quantity in the stock unit, cost per stock unit. */
    private static function stockIn(Delivery $delivery, PoLine $po, DeliveryLine $line, int $areaId, User $user): void
    {
        $factor = (string) $po->item->units->stock_per_purchase;
        $quantity = BigDecimal::of((string) $line->quantity_accepted)->multipliedBy($factor)->toScale(4, RoundingMode::HalfUp);
        $cost = BigDecimal::of($line->unit_price_paisa)->dividedBy($factor, (int) config('inventory.costing.scale'), RoundingMode::HalfUp);

        Stock::receive(
            'receipt', $po->item_id, $areaId, (string) $quantity, (string) $cost, (string) $delivery->received_on, $user,
            $line->lot_code ?: sprintf('%s-%d', $delivery->number, $po->id), $line->expiry_on, $line, $delivery->purchaseOrder->supplier_id, $line->id,
        );
    }

    /**
     * Accepted quantity so far for each line of the order, keyed by PO line id, as text.
     *
     * @return array<int, string>
     */
    public static function receivedByLine(PurchaseOrder $order): array
    {
        return DB::table('delivery_lines')
            ->join('po_lines', 'po_lines.id', '=', 'delivery_lines.po_line_id')
            ->where('po_lines.purchase_order_id', $order->id)
            ->groupBy('delivery_lines.po_line_id')
            ->selectRaw('delivery_lines.po_line_id, sum(delivery_lines.quantity_accepted) as accepted')
            ->pluck('accepted', 'po_line_id')
            ->map(fn ($value) => (string) $value)
            ->all();
    }

    private static function fullyReceived(PurchaseOrder $order): bool
    {
        $received = self::receivedByLine($order);

        return $order->lines->every(fn ($line) => BigDecimal::of($received[$line->id] ?? '0')->isGreaterThanOrEqualTo((string) $line->quantity));
    }

    private static function recordPrice(PurchaseOrder $order, int $itemId, int $price, int $deliveryLineId, string $on): void
    {
        $listing = SupplierItem::query()->firstOrNew(['supplier_id' => $order->supplier_id, 'item_id' => $itemId]);
        $previous = $listing->last_price_paisa;
        $listing->last_price_paisa = $price;
        $listing->save();

        PriceHistory::query()->create([
            'item_id' => $itemId, 'supplier_id' => $order->supplier_id, 'delivery_line_id' => $deliveryLineId,
            'price_paisa' => $price, 'previous_paisa' => $previous, 'recorded_on' => $on,
        ]);

        if ($previous === null || $previous === 0 || $previous === $price) {
            return;
        }

        $change = BigDecimal::of($price - $previous)->multipliedBy(100)->dividedBy($previous, 2, RoundingMode::HalfUp);

        if ($change->abs()->isGreaterThan((int) Settings::get('price_alert_percent'))) {
            self::alert($order, $itemId, $price, $previous, (string) $change);
        }
    }

    private static function alert(PurchaseOrder $order, int $itemId, int $price, int $previous, string $change): void
    {
        try {
            $users = User::permission(['purchase_orders.create', 'purchase_orders.approve'])->get();
        } catch (PermissionDoesNotExist) {
            return;
        }

        Notify::send($users, 'purchasing.price_changed', [
            'item' => $order->lines->firstWhere('item_id', $itemId)->item->name,
            'supplier' => $order->supplier->name,
            'new' => self::taka($price),
            'old' => self::taka($previous),
            'change' => ($change > 0 ? '+' : '').$change.'%',
        ], '/price-history');
    }

    private static function taka(int $paisa): string
    {
        return 'Tk '.number_format($paisa / 100, 2);
    }
}
