<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Invoice;
use App\Support\Payments;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'delivery_id' => $this->delivery_id,
            'delivery' => $this->delivery?->number,
            'invoice_date' => $this->invoice_date,
            'total_paisa' => $this->total_paisa,
            'paid_paisa' => $this->paid(),
            'outstanding_paisa' => $this->total_paisa - $this->paid(),
            'payment_status' => Payments::status($this->total_paisa, $this->paid()),
        ];
    }

    private function paid(): int
    {
        return (int) ($this->resource->getAttribute('allocations_sum_amount_paisa') ?? $this->allocations()->sum('amount_paisa'));
    }
}
