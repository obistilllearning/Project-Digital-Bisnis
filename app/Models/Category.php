<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'icon', 'color', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected static function booted(): void
    {
        // Slug otomatis dari nama, dengan dedup (makanan, makanan-1, ...).
        static::saving(function (Category $cat) {
            if (empty($cat->slug)) {
                $base = Str::slug($cat->name) ?: 'kategori';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->where('id', '!=', $cat->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $cat->slug = $slug;
            }
        });
    }
}
