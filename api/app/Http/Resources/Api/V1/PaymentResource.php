<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Payment;
use App\Support\Payments;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'method' => $this->method,
            'paid_on' => $this->paid_on,
            'reference' => $this->reference,
            'amount_paisa' => $this->amount_paisa,
            'allocated_paisa' => $this->amount_paisa < 0 ? $this->amount_paisa : $this->amount_paisa - Payments::remainder($this->resource),
            'advance_paisa' => Payments::remainder($this->resource),
            'is_reversal' => $this->reverses_id !== null,
            'reverses_id' => $this->reverses_id,
            'reversed' => $this->when($this->reverses_id === null, fn () => $this->reversal()->exists()),
            'notes' => $this->notes,
            'created_by' => $this->creator?->name,
            'allocations' => $this->whenLoaded('allocations', fn () => $this->allocations->map(fn ($a) => [
                'id' => $a->id, 'invoice_id' => $a->invoice_id, 'invoice' => $a->invoice?->number, 'amount_paisa' => $a->amount_paisa,
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
