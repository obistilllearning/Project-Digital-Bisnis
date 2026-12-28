<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Promo extends Model
{
    use BelongsToTenant, HasFactory;

    const TYPE_PERCENT = 'percent';

    const TYPE_RUPIAH = 'rupiah';

    const TYPE_B1G1 = 'b1g1';

    const TYPES = [self::TYPE_PERCENT, self::TYPE_RUPIAH, self::TYPE_B1G1];

    protected $fillable = ['name', 'type', 'value', 'code', 'applies_to', 'min_subtotal', 'starts_at', 'ends_at', 'active'];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal' => 'integer',
        'applies_to' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @param  array<int, array{quantity?: int, price?: int}>  $items
     */
    public function computeDiscount(int $subtotal, array $items = []): int
    {
        if (! $this->isLive() || $subtotal < $this->min_subtotal) {
            return 0;
        }

        $discount = match ($this->type) {
            self::TYPE_PERCENT => (int) floor($subtotal * $this->value / 100),
            self::TYPE_RUPIAH => $this->value,
            self::TYPE_B1G1 => $this->computeB1G1Discount($items),
            default => 0,
        };

        // Diskon tidak boleh melebihi subtotal.
        return max(0, min($discount, $subtotal));
    }

    private function computeB1G1Discount(array $items): int
    {
        // Sederhana: untuk tiap produk dengan qty >= 2, diskon = harga * floor(qty/2).
        $total = 0;
        foreach ($items as $it) {
            if (($it['quantity'] ?? 0) >= 2) {
                $total += ($it['price'] ?? 0) * intdiv($it['quantity'], 2);
            }
        }

        return $total;
    }

    public function isLive(?\DateTimeInterface $now = null): bool
    {
        return $this->status($now) === 'live';
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_PERCENT => 'Persen',
            self::TYPE_RUPIAH => 'Rupiah',
            self::TYPE_B1G1 => 'Beli 1 Gratis 1',
            default => (string) $this->type,
        };
    }

    /** live | scheduled | expired | inactive */
    public function status(?\DateTimeInterface $now = null): string
    {
        $now = $now ? Carbon::instance($now) : now();

        if (! $this->active) {
            return 'inactive';
        }
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return 'scheduled';
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return 'expired';
        }

        return 'live';
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function scopeLive(Builder $q, ?\DateTimeInterface $now = null): Builder
    {
        $now = $now ?? now();

        return $q->where('active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function scopeByCode(Builder $q, string $code): Builder
    {
        return $q->whereRaw('UPPER(code) = ?', [strtoupper($code)]);
    }
}
