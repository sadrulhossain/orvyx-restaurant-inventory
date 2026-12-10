<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Delivery;
use App\Models\PurchaseOrder;
use App\Support\ItemUnits;
use App\Support\Purchasing;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Receiving against an approved purchase order: accepted and rejected quantities per line, lot and expiry, and the supplier's invoice. */
class StoreDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Delivery::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $order = $this->order();

        return [
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Purchasing::today()],
            'storage_area_id' => ['required', 'integer', Rule::exists('storage_areas', 'id')->where('active', true)->where('outlet_id', $order->outlet_id)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.po_line_id' => ['required', 'integer', 'distinct', Rule::exists('po_lines', 'id')->where('purchase_order_id', $order->id)],
            'lines.*.quantity_accepted' => ['sometimes', 'nullable', 'decimal:0,4', 'gte:0', 'max:999999999'],
            'lines.*.quantity_rejected' => ['sometimes', 'nullable', 'decimal:0,4', 'gte:0', 'max:999999999'],
            'lines.*.reject_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
            'lines.*.unit_price_paisa' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:9000000000000'],
            'lines.*.lot_code' => ['sometimes', 'nullable', 'string', 'max:60'],
            'lines.*.expiry_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:received_on'],
            'invoice' => ['sometimes', 'nullable', 'array'],
            'invoice.number' => ['required_with:invoice', 'string', 'max:60', Rule::unique('invoices', 'number')->where('supplier_id', $order->supplier_id)],
            'invoice.invoice_date' => ['required_with:invoice', 'date_format:Y-m-d'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $order = $this->order();

            if (! in_array($order->status, ['approved', 'partly_received'], true)) {
                $validator->errors()->add('purchase_order', 'Only an approved purchase order can be received.');

                return;
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $received = Purchasing::receivedByLine($order);
            $lines = $order->lines->keyBy('id');

            foreach ($this->input('lines') as $index => $row) {
                $accepted = BigDecimal::of($row['quantity_accepted'] ?? '0');
                $rejected = BigDecimal::of($row['quantity_rejected'] ?? '0');

                if ($accepted->isZero() && $rejected->isZero()) {
                    $validator->errors()->add("lines.{$index}.quantity_accepted", 'Enter an accepted or a rejected quantity.');
                } elseif ($rejected->isGreaterThan(0) && trim((string) ($row['reject_reason'] ?? '')) === '') {
                    $validator->errors()->add("lines.{$index}.reject_reason", 'Say why the goods were rejected.');
                }

                $left = BigDecimal::of((string) $lines[$row['po_line_id']]->quantity)->minus($received[$row['po_line_id']] ?? '0');

                if ($accepted->isGreaterThan($left)) {
                    $validator->errors()->add("lines.{$index}.quantity_accepted", 'Only '.ItemUnits::plain((string) $left).' is still to receive on this line.');
                }
            }
        }];
    }

    private function order(): PurchaseOrder
    {
        /** @var PurchaseOrder */
        return $this->route('purchase_order')->loadMissing('lines');
    }
}
