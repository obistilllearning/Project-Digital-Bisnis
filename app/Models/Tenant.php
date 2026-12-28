<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Satu cafe yang berlangganan Kasivo. */
class Tenant extends Model
{
    const TRIAL_DAYS = 14;

    // Paket, masa aktif, dan status sengaja tidak fillable: hanya diubah lewat kode server.
    protected $fillable = ['name', 'phone', 'address', 'receipt_footer'];

    protected $casts = [
        'is_active' => 'boolean',
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            $base = Str::slug($tenant->name) ?: 'cafe';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            $tenant->slug = $slug;
        });
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function onTrial(): bool
    {
        return ! $this->plan->isFree() && ! $this->subscription_ends_at?->isFuture() && (bool) $this->trial_ends_at?->isFuture();
    }

    /** Paket gratis selalu aktif; paket berbayar aktif selama trial atau masa langganan. */
    public function subscriptionActive(): bool
    {
        return $this->plan->isFree() || $this->onTrial() || (bool) $this->subscription_ends_at?->isFuture();
    }

    public function activeUntil(): ?Carbon
    {
        if ($this->plan->isFree()) {
            return null;
        }

        return collect([$this->trial_ends_at, $this->subscription_ends_at])->filter()->max();
    }

    public function canExport(): bool
    {
        return $this->plan->can_export;
    }

    /** suspended | free | trial | active | expired */
    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'suspended',
            $this->plan->isFree() => 'free',
            $this->onTrial() => 'trial',
            $this->subscriptionActive() => 'active',
            default => 'expired',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            'suspended' => 'Ditangguhkan',
            'free' => 'Gratis',
            'trial' => 'Masa coba',
            'active' => 'Aktif',
            default => 'Kedaluwarsa',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status()) {
            'suspended' => 'danger',
            'free' => 'secondary',
            'trial' => 'info',
            'active' => 'success',
            default => 'warning',
        };
    }
}
