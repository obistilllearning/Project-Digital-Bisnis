<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pengajuan/pembayaran langganan. Dibaca lewat $tenant->subscriptions() atau panel super admin. */
class Subscription extends Model
{
    const STATUS_PENDING = 'pending';

    const STATUS_PAID = 'paid';

    const STATUS_REJECTED = 'rejected';

    protected $fillable = ['tenant_id', 'plan_id', 'months', 'amount', 'status', 'starts_at', 'ends_at', 'paid_at'];

    protected $casts = [
        'months' => 'integer',
        'amount' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu konfirmasi',
            self::STATUS_PAID => 'Lunas',
            default => 'Ditolak',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_PAID => 'success',
            default => 'danger',
        };
    }

    /** Pendapatan bulanan (MRR) dari langganan berbayar yang sedang berjalan. */
    public static function monthlyRecurringRevenue(): int
    {
        return (int) static::where('status', self::STATUS_PAID)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->get()
            ->sum(fn (self $s) => $s->amount / $s->months);
    }
}
