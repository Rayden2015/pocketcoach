<?php

namespace App\Models;

use App\Enums\TenantRole;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'headline',
    'bio',
    'email',
    'google_id',
    'phone',
    'avatar_url',
    'avatar_disk_path',
    'linkedin_url',
    'website_url',
    'twitter_url',
    'coach_credentials_disk_path',
    'coach_credentials_note',
    'timezone',
    'locale',
    'goals',
    'password',
    'is_super_admin',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'goals' => 'array',
            'is_super_admin' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty('avatar_disk_path') && $user->getOriginal('avatar_disk_path')) {
                Storage::disk('public')->delete($user->getOriginal('avatar_disk_path'));
            }
            if ($user->isDirty('coach_credentials_disk_path') && $user->getOriginal('coach_credentials_disk_path')) {
                Storage::disk('public')->delete($user->getOriginal('coach_credentials_disk_path'));
            }
        });

        static::deleting(function (User $user): void {
            if ($user->avatar_disk_path) {
                Storage::disk('public')->delete($user->avatar_disk_path);
            }
            if ($user->coach_credentials_disk_path) {
                Storage::disk('public')->delete($user->coach_credentials_disk_path);
            }
        });
    }

    public function resolvedAvatarUrl(): ?string
    {
        if ($this->avatar_disk_path) {
            return Storage::disk('public')->url($this->avatar_disk_path);
        }

        return filled($this->avatar_url) ? (string) $this->avatar_url : null;
    }

    public function resolvedCoachCredentialsUrl(): ?string
    {
        if ($this->coach_credentials_disk_path) {
            return Storage::disk('public')->url($this->coach_credentials_disk_path);
        }

        return null;
    }

    /**
     * @return BelongsToMany<Tenant, $this, TenantMembership>
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_memberships', 'user_id', 'tenant_id')
            ->using(TenantMembership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<TenantMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Whether the user leads or administrates at least one space (or is platform super-admin).
     */
    public function coachesAnySpace(): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        return $this->memberships()->whereIn('role', TenantRole::staffValues())->exists();
    }

    /**
     * @return HasMany<CoachBookingSetting, $this>
     */
    public function coachBookingSettings(): HasMany
    {
        return $this->hasMany(CoachBookingSetting::class, 'coach_user_id');
    }

    /**
     * @return HasMany<DeviceToken, $this>
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
