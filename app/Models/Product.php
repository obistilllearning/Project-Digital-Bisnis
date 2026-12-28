<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use App\Tenancy\PlanLimit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'name', 'description', 'price', 'stock', 'category', 'category_id', 'image', 'is_best_seller',
    ];

    protected $casts = [
        'price' => 'integer',
        'stock' => 'integer',
        'is_best_seller' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(fn (Product $product) => PlanLimit::check($product, 'max_products', 'produk'));
    }

    /**
     * Catatan: tabel products masih punya kolom teks lama `category` (backward-compat),
     * sehingga $product->category selalu mengembalikan STRING kolom itu, bukan relasi.
     * Untuk mengakses model Category pakai relasi kategori(): $product->kategori->name.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /** Alias sesuai materi; gunakan untuk query (whereHas('category')), bukan untuk akses properti. */
    public function category(): BelongsTo
    {
        return $this->kategori();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/products/'.$this->image) : null;
    }
}
