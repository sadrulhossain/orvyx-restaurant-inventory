<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'is_central_kitchen', 'address', 'phone', 'active'])]
class Outlet extends Model
{
    use Auditable;

    protected $attributes = ['active' => true, 'is_central_kitchen' => false];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_central_kitchen' => 'boolean'];
    }

    /** @return HasMany<StorageArea, $this> */
    public function storageAreas(): HasMany
    {
        return $this->hasMany(StorageArea::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @param  Builder<Outlet>  $query
     * @return Builder<Outlet>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->hasAllOutlets() ? $query : $query->whereIn($this->qualifyColumn('id'), $user->outlets()->pluck('outlets.id'));
    }
}
