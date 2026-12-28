<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_number', 32)->nullable()->unique()->after('id');
            $table->enum('status', ['pending', 'paid', 'cancelled', 'refunded'])->default('paid')->after('payment_method');
            $table->decimal('subtotal', 12, 2)->default(0)->after('status');
            $table->decimal('discount', 12, 2)->default(0)->after('subtotal');
            $table->decimal('tax', 12, 2)->default(0)->after('discount');
            $table->decimal('amount_paid', 12, 2)->default(0)->after('tax');
            $table->decimal('change_amount', 12, 2)->default(0)->after('amount_paid');
            $table->string('customer_name', 100)->nullable()->after('change_amount');
            $table->text('notes')->nullable()->after('customer_name');
        });

        // Backfill order_number untuk row lama: INV-{tanggal transaksi}-{urut per hari}.
        $counter = [];
        DB::table('orders')->whereNull('order_number')->orderBy('id')->get()->each(function ($o) use (&$counter) {
            $day = date('Ymd', strtotime($o->transaction_time ?? $o->created_at ?? 'now'));
            $counter[$day] = ($counter[$day] ?? 0) + 1;
            DB::table('orders')->where('id', $o->id)->update([
                'order_number' => 'INV-'.$day.'-'.str_pad($counter[$day], 4, '0', STR_PAD_LEFT),
                'subtotal' => $o->total_price,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['order_number']);
            $table->dropColumn([
                'order_number', 'status', 'subtotal', 'discount', 'tax',
                'amount_paid', 'change_amount', 'customer_name', 'notes',
            ]);
        });
    }
};
