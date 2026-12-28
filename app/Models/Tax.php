<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Tax extends Model
{
    use BelongsToTenant, HasFactory;

    const TYPE_PERCENT = 'percent';

    const TYPE_RUPIAH = 'rupiah';

    const TYPES = [self::TYPE_PERCENT, self::TYPE_RUPIAH];

    protected $fillable = ['name', 'type', 'value', 'min_subtotal', 'starts_at', 'ends_at', 'active'];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_tax')->withPivot(['name', 'type', 'value', 'amount'])->withTimestamps();
    }

    /** Hitung pajak dari dasar pengenaan (subtotal setelah diskon). */
    public function computeTax(int $base): int
    {
        if (! $this->isLive() || $base <= 0 || $base < $this->min_subtotal) {
            return 0;
        }

        return match ($this->type) {
            self::TYPE_PERCENT => (int) round($base * $this->value / 100),
            self::TYPE_RUPIAH => $this->value,
            default => 0,
        };
    }

    /**
     * Semua pajak yang berlaku untuk dasar pengenaan ini.
     *
     * @return array{lines: list<array{tax: Tax, amount: int}>, total: int}
     */
    public static function calculate(int $base): array
    {
        $lines = [];
        foreach (self::live()->orderBy('id')->get() as $tax) {
            $amount = $tax->computeTax($base);
            if ($amount > 0) {
                $lines[] = ['tax' => $tax, 'amount' => $amount];
            }
        }

        return ['lines' => $lines, 'total' => array_sum(array_column($lines, 'amount'))];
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

    public function scopeLive(Builder $q, ?\DateTimeInterface $now = null): Builder
    {
        $now = $now ?? now();

        return $q->where('active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }
}
