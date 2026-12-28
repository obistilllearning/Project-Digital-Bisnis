<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL raw karena ALTER enum tricky.
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY roles VARCHAR(20) NOT NULL DEFAULT 'kasir'");
        } else {
            // SQLite (dipakai php artisan test).
            Schema::table('users', fn (Blueprint $table) => $table->string('roles', 20)->default('kasir')->change());
        }
        DB::table('users')->whereIn('roles', ['user', 'staff'])->update(['roles' => 'kasir']);
        // 'admin' tetap 'admin'
    }

    public function down(): void
    {
        DB::table('users')->whereIn('roles', ['kasir', 'owner'])->update(['roles' => 'user']);
        DB::statement("ALTER TABLE users MODIFY roles ENUM('admin','staff','user') NOT NULL DEFAULT 'user'");
    }
};
