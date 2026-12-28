<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use BelongsToTenant, HasFactory;

    const SHIFT_PAGI = 'Pagi';

    const SHIFT_SIANG = 'Siang';

    const SHIFT_MALAM = 'Malam';

    const SHIFTS = [self::SHIFT_PAGI, self::SHIFT_SIANG, self::SHIFT_MALAM];

    protected $fillable = [
        'user_id', 'shift_label', 'opening_float', 'opening_note', 'opened_at',
        'cash_in', 'cash_out', 'physical_count', 'expected_cash', 'variance', 'closing_note', 'closed_at',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opening_float' => 'integer',
        'cash_in' => 'integer',
        'cash_out' => 'integer',
        'physical_count' => 'integer',
        'expected_cash' => 'integer',
        'variance' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return is_null($this->closed_at);
    }

    public function getIsBalancedAttribute(): bool
    {
        return $this->variance === 0;
    }

    /** Uang tunai yang masuk laci dari order lunas (tanpa kembalian). */
    public function cashRevenue(): int
    {
        return (int) $this->orders()
            ->where('payment_method', 'cash')
            ->where('status', Order::STATUS_PAID)
            ->sum('total_price');
    }

    /** @return array<string, float> payment_method => total */
    public function revenueByMethod(): array
    {
        return $this->orders()
            ->where('status', Order::STATUS_PAID)
            ->selectRaw('payment_method, SUM(total_price) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();
    }

    /** Uang tunai yang seharusnya ada di laci. */
    public function computeExpected(?int $cashIn = null, ?int $cashOut = null): int
    {
        return $this->opening_float
            + ($cashIn ?? $this->cash_in)
            - ($cashOut ?? $this->cash_out)
            + $this->cashRevenue();
    }

    /**
     * Tutup shift: hitung expected & variance di server (dipakai web & API).
     *
     * @param  array{physical_count: int, cash_in?: int|null, cash_out?: int|null, closing_note?: string|null}  $data
     */
    public function closeWith(array $data): self
    {
        $cashIn = (int) ($data['cash_in'] ?? $this->cash_in);
        $cashOut = (int) ($data['cash_out'] ?? $this->cash_out);
        $expected = $this->computeExpected($cashIn, $cashOut);

        $this->update([
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'physical_count' => (int) $data['physical_count'],
            'closing_note' => $data['closing_note'] ?? null,
            'expected_cash' => $expected,
            'variance' => (int) $data['physical_count'] - $expected,
            'closed_at' => now(),
        ]);

        return $this;
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('closed_at');
    }

    public function scopeForUser(Builder $q, int $userId): Builder
    {
        return $q->where('user_id', $userId);
    }

    public static function currentFor(int $userId): ?self
    {
        return static::open()->forUser($userId)->latest('opened_at')->first();
    }
}
