<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToTenant, HasFactory;

    const STATUS_PENDING = 'pending';

    const STATUS_PAID = 'paid';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_number', 'transaction_time', 'total_price', 'total_item', 'kasir_id', 'cash_session_id', 'promo_id',
        'payment_method', 'status', 'subtotal', 'discount', 'discount_amount', 'tax', 'amount_paid', 'change_amount',
        'customer_name', 'notes', 'refunded_at', 'refund_reason', 'refund_note', 'refund_amount', 'refunded_by_user_id',
    ];

    protected $casts = [
        'transaction_time' => 'datetime',
        'refunded_at' => 'datetime',
        'total_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'discount_amount' => 'integer',
        'tax' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
    ];

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id')->withTrashed();
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    /** Pajak yang dikenakan (data pivot = salinan saat transaksi). */
    public function taxes(): BelongsToMany
    {
        return $this->belongsToMany(Tax::class, 'order_tax')->withPivot(['name', 'type', 'value', 'amount'])->withTimestamps();
    }

    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by_user_id')->withTrashed();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = self::generateOrderNumber();
            }
            if (empty($order->status)) {
                $order->status = self::STATUS_PAID;
            }
            // Otomatis tempelkan ke shift kasir yang sedang terbuka (Step 16).
            if (empty($order->cash_session_id) && $order->kasir_id) {
                $order->cash_session_id = CashSession::currentFor((int) $order->kasir_id)?->id;
            }
        });
    }

    /** INV-YYYYMMDD-0001, urut per hari. */
    public static function generateOrderNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $last = self::where('order_number', 'like', $prefix.'%')->max('order_number');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    /** Batasi ke order yang boleh dilihat user: kasir hanya miliknya sendiri. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isAdmin() ? $q : $q->where('kasir_id', $user->id);
    }

    /**
     * Filter daftar pesanan (dipakai halaman index & export Excel supaya hasilnya sama).
     *
     * @param  array<string, mixed>  $f  q, date_from, date_to, payment_method, kasir_id, status
     */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('order_number', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")))
            ->when($f['date_from'] ?? null, fn ($q, $d) => $q->whereDate('transaction_time', '>=', $d))
            ->when($f['date_to'] ?? null, fn ($q, $d) => $q->whereDate('transaction_time', '<=', $d))
            ->when($f['payment_method'] ?? null, fn ($q, $v) => $q->where('payment_method', $v))
            ->when($f['kasir_id'] ?? null, fn ($q, $v) => $q->where('kasir_id', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v));
    }

    public function paymentLabel(): string
    {
        return config('pos.payment_methods.'.$this->payment_method, strtoupper((string) $this->payment_method));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Lunas',
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_REFUNDED => 'Refund',
            default => (string) $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'success',
            self::STATUS_PENDING => 'warning',
            self::STATUS_CANCELLED => 'danger',
            self::STATUS_REFUNDED => 'info',
            default => 'secondary',
        };
    }
}
