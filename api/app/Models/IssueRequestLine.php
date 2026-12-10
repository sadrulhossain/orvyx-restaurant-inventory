<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'quantity'])]
class IssueRequestLine extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['item_id' => 'integer', 'quantity' => 'decimal:4'];
    }

    /** @return BelongsTo<IssueRequest, $this> */
    public function issueRequest(): BelongsTo
    {
        return $this->belongsTo(IssueRequest::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
