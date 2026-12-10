<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['from_area_id', 'to_area_id', 'notes'])]
class Transfer extends Model
{
    use Auditable;

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['from_area_id' => 'integer', 'to_area_id' => 'integer'];
    }

    /** @return BelongsTo<StorageArea, $this> */
    public function fromArea(): BelongsTo
    {
        return $this->belongsTo(StorageArea::class, 'from_area_id');
    }

    /** @return BelongsTo<StorageArea, $this> */
    public function toArea(): BelongsTo
    {
        return $this->belongsTo(StorageArea::class, 'to_area_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<TransferLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(TransferLine::class)->orderBy('id');
    }
}
