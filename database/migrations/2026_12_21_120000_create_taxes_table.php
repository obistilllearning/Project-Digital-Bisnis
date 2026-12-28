<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('type', ['percent', 'rupiah']);
            $table->integer('value')->default(0);
            $table->integer('min_subtotal')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'starts_at', 'ends_at'], 'taxes_window_idx');
        });

        // Satu pesanan bisa kena beberapa pajak (mis. PPN + service charge).
        // Nama, tipe, dan nilai disalin saat transaksi supaya riwayat tidak berubah kalau pajaknya diedit.
        Schema::create('order_tax', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->enum('type', ['percent', 'rupiah']);
            $table->integer('value')->default(0);
            $table->integer('amount')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_tax');
        Schema::dropIfExists('taxes');
    }
};
