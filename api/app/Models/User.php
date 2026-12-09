<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Contracts\Attachable;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAttachments;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'all_outlets'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements Attachable, OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasAttachments, HasFactory, HasRoles, Notifiable;

    /** Roles and permissions are stored for the Passport `api` guard. */
    protected string $guard_name = 'api';

    protected $attributes = ['all_outlets' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'all_outlets' => 'boolean',
        ];
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Revokes every access token (and its refresh tokens), optionally keeping one. */
    public function revokeSessions(?string $exceptTokenId = null): void
    {
        $ids = $this->tokens()->when($exceptTokenId, fn ($q) => $q->where('id', '!=', $exceptTokenId))->pluck('id');

        RefreshToken::query()->whereIn('access_token_id', $ids)->update(['revoked' => true]);
        Token::query()->whereIn('id', $ids)->update(['revoked' => true]);
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole(config('access.superadmin_role'));
    }

    /** @return BelongsToMany<Outlet, $this> */
    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class);
    }

    /** Not limited to particular outlets. */
    public function hasAllOutlets(): bool
    {
        return $this->all_outlets || $this->isSuperadmin();
    }

    public function canAccessOutlet(int $outletId): bool
    {
        return $this->hasAllOutlets() || $this->outlets()->whereKey($outletId)->exists();
    }

    /** True when every outlet the other user can reach is one this user can reach too. */
    public function coversOutletsOf(User $other): bool
    {
        return $this->hasAllOutlets()
            || (! $other->hasAllOutlets() && ! $other->outlets()->whereNotIn('outlets.id', $this->outlets()->select('outlets.id'))->exists());
    }
}
