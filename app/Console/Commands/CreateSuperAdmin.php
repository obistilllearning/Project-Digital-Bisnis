<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'kasivo:super-admin {email : Email untuk login}';

    protected $description = 'Buat akun super admin (pemilik SaaS), atau ganti password-nya bila sudah ada';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $user = User::withTrashed()->where('email', $email)->first();

        if ($user && ! $user->is_super_admin) {
            $this->error('Email itu sudah dipakai akun cafe. Gunakan email lain.');

            return self::FAILURE;
        }

        $password = $this->secret('Password baru (minimal 8 karakter, tidak terlihat saat diketik)');
        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        ($user ?? new User(['name' => 'Super Admin', 'email' => $email]))
            ->forceFill(['password' => $password, 'is_super_admin' => true, 'is_active' => true])
            ->save();

        $this->info("Super admin {$email} siap. Login lewat halaman masuk biasa.");

        return self::SUCCESS;
    }
}
