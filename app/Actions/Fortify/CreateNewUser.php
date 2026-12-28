<?php

namespace App\Actions\Fortify;

use App\Actions\RegisterTenant;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Pendaftaran publik = mendaftarkan cafe baru beserta akun pemiliknya.
 * Akun kasir/admin dibuat oleh owner dari menu Pengguna.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private RegisterTenant $registerTenant) {}

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $data = Validator::make($input, [
            'store_name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'plan' => ['required', Rule::exists('plans', 'slug')],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ], [], [
            'store_name' => 'nama cafe',
            'phone' => 'nomor telepon',
            'address' => 'alamat',
            'plan' => 'paket',
            'name' => 'nama pemilik',
        ])->validate();

        return ($this->registerTenant)($data);
    }
}
