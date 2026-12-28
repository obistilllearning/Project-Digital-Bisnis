<?php

namespace App\Http\Controllers;

use App\Actions\DeleteUserAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('pages.profile.index', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Sengaja tidak menerima roles/is_active: profil hanya untuk data pribadi.
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], [], ['name' => 'nama lengkap']);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete('avatars/'.$user->avatar);
            }
            $data['avatar'] = basename($request->file('avatar')->store('avatars', 'public'));
        }

        $user->update($data);

        return back()->with('success', __('Profil berhasil diperbarui.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'password.different' => __('Password baru harus berbeda dari password sekarang.'),
        ], [
            'password' => 'password baru',
        ]);

        $request->user()->update(['password' => $request->password]);

        return redirect()->route('profile.show', ['tab' => 'password'])
            ->with('success', __('Password berhasil diubah.'));
    }

    public function destroy(Request $request, DeleteUserAccount $deleteAccount): RedirectResponse
    {
        $request->validate([
            'confirmation' => ['required', 'in:HAPUS AKUN'],
            'delete_password' => ['required', 'current_password'],
        ], [
            'confirmation.in' => __('Ketik persis "HAPUS AKUN" (huruf besar) untuk konfirmasi.'),
        ], [
            'confirmation' => 'konfirmasi',
            'delete_password' => 'password',
        ]);

        $deleteAccount($request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('Akun Anda telah dihapus.'));
    }
}
