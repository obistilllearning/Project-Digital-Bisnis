<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Tenancy\BelongsToTenant;
use App\Tenancy\PlanLimit;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToTenant, HasApiTokens, HasFactory, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'roles', 'avatar', 'is_active', 'last_login_at', 'last_login_ip',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected $appends = ['avatar_url'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (User $user) => PlanLimit::check($user, 'max_users', 'pengguna'));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'kasir_id');
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    public function getAvatarUrlAttribute(): string
    {
        return $this->avatar
            ? asset('storage/avatars/'.$this->avatar)
            : 'https://ui-avatars.com/api/?name='.urlencode((string) $this->name).'&background=3B82F6&color=fff';
    }

    public function role(): ?UserRole
    {
        return UserRole::tryFrom((string) $this->roles);
    }

    public function isOwner(): bool
    {
        return $this->roles === UserRole::Owner->value;
    }

    public function isAdmin(): bool
    {
        return in_array($this->roles, [UserRole::Owner->value, UserRole::Admin->value], true);
    }

    public function isKasir(): bool
    {
        return $this->roles === UserRole::Kasir->value;
    }
}
