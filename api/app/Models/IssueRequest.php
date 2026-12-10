<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['outlet_id', 'storage_area_id', 'needed_on', 'notes'])]
class IssueRequest extends Model
{
    use Auditable;

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['outlet_id' => 'integer', 'storage_area_id' => 'integer'];
    }

    /** @return BelongsTo<Outlet, $this> */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** @return BelongsTo<StorageArea, $this> */
    public function storageArea(): BelongsTo
    {
        return $this->belongsTo(StorageArea::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<IssueRequestLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(IssueRequestLine::class)->orderBy('id');
    }
}
