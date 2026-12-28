<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paket langganan. NULL pada kolom max_* = tanpa batas.
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('price')->default(0); // per bulan
            $table->unsignedInteger('max_products')->nullable();
            $table->unsignedInteger('max_users')->nullable();
            $table->boolean('can_export')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Satu tenant = satu cafe.
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('receipt_footer')->nullable();
            $table->foreignId('plan_id')->constrained();
            $table->boolean('is_active')->default(true); // false = ditangguhkan super admin
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->timestamps();
        });

        // Riwayat pengajuan & pembayaran langganan.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->unsignedSmallInteger('months');
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending'); // pending|paid|rejected
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        // Paket awal adalah data acuan yang wajib ada, jadi diisi lewat migration (bukan seeder).
        $now = now();
        DB::table('plans')->insert([
            ['name' => 'Gratis', 'slug' => 'gratis', 'description' => 'Untuk mencoba dan cafe kecil.', 'price' => 0,
                'max_products' => 20, 'max_users' => 2, 'can_export' => false, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Basic', 'slug' => 'basic', 'description' => 'Untuk cafe yang mulai berkembang.', 'price' => 99000,
                'max_products' => 200, 'max_users' => 5, 'can_export' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pro', 'slug' => 'pro', 'description' => 'Tanpa batas produk dan pengguna.', 'price' => 199000,
                'max_products' => null, 'max_users' => null, 'can_export' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('plans');
    }
};
