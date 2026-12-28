<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('category')->default('food')->change(); // ENUM → VARCHAR
            $table->unsignedBigInteger('category_id')->nullable()->after('category');
            // optional: $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('category_id');
            $table->enum('category', ['food', 'drink', 'snack'])->default('food')->change();
        });
    }
};
