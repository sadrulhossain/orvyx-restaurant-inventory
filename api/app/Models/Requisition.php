<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['outlet_id', 'needed_on', 'notes', 'status'])]
class Requisition extends Model
{
    use Auditable;

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['outlet_id' => 'integer'];
    }

    /** @return BelongsTo<Outlet, $this> */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<RequisitionLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(RequisitionLine::class)->orderBy('id');
    }

    /** @return HasOne<PurchaseOrder, $this> */
    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }
}
