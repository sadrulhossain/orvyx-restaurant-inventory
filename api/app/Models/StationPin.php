<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StationPin extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $hidden = ['pin_hash'];

    protected function casts(): array
    {
        return ['locked_until' => 'datetime', 'last_used_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
