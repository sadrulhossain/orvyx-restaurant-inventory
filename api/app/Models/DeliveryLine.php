<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['po_line_id', 'quantity_accepted', 'quantity_rejected', 'reject_reason', 'unit_price_paisa', 'lot_code', 'expiry_on'])]
class DeliveryLine extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['po_line_id' => 'integer', 'quantity_accepted' => 'decimal:4', 'quantity_rejected' => 'decimal:4', 'unit_price_paisa' => 'integer'];
    }

    /** @return BelongsTo<Delivery, $this> */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    /** @return BelongsTo<PoLine, $this> */
    public function poLine(): BelongsTo
    {
        return $this->belongsTo(PoLine::class);
    }
}
