<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const TABLES = ['users', 'categories', 'products', 'orders', 'order_items', 'cash_sessions', 'promos', 'taxes'];

    /** Kolom yang tadinya unik untuk seluruh aplikasi, sekarang cukup unik per tenant. */
    private const UNIQUES = ['categories' => 'slug', 'orders' => 'order_number', 'promos' => 'code'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('roles');
        });

        // Data yang sudah ada sebelum SaaS dipindahkan ke satu tenant pertama.
        $hasData = collect(self::TABLES)->contains(fn ($t) => DB::table($t)->exists());
        if ($hasData) {
            $storeName = config('pos.store_name') ?: 'Kasivo';
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => $storeName,
                'slug' => Str::slug($storeName) ?: 'cafe-1',
                'phone' => config('pos.store_phone'),
                'address' => config('pos.store_address'),
                'receipt_footer' => config('pos.receipt_footer'),
                'plan_id' => DB::table('plans')->where('slug', 'pro')->value('id'),
                'subscription_ends_at' => now()->addYear(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach (self::TABLES as $name) {
                DB::table($name)->update(['tenant_id' => $tenantId]);
            }
        }

        // Setelah terisi, tenant_id wajib. Pengecualian: users, karena super admin tidak punya tenant.
        foreach (array_diff(self::TABLES, ['users']) as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger('tenant_id')->nullable(false)->change());
        }

        foreach (self::UNIQUES as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique([$column]);
                $table->unique(['tenant_id', $column]);
            });
        }
    }

    public function down(): void
    {
        // Catatan: gagal bila dua tenant sudah memakai nilai yang sama (mis. nomor invoice).
        foreach (self::UNIQUES as $name => $column) {
            Schema::table($name, fn (Blueprint $table) => $table->unique($column));
        }
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(['tenant_id']));
        }
        foreach (self::UNIQUES as $name => $column) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique(['tenant_id', $column]));
        }
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('tenant_id'));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_super_admin'));
    }
};
