<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UserStoreRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')
                ->orWhere('phone', 'like', '%'.$request->q.'%')))
            ->when($request->filled('role'), fn ($q) => $q->where('roles', $request->role))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('pages.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('pages.users.create', ['user' => new User(['is_active' => true, 'roles' => UserRole::Kasir->value])]);
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->storeAvatar($request->file('avatar'));
        }

        User::create($data);

        return redirect()->route('user.index')
            ->with('success', __('messages.created', ['resource' => 'Pengguna']));
    }

    public function show(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        return redirect()->route('user.edit', $user);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('pages.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $this->deleteAvatar($user);
            $data['avatar'] = $this->storeAvatar($request->file('avatar'));
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteAvatar($user);
            $data['avatar'] = null;
        }

        // Password kosong = tidak diubah.
        if (empty($data['password'])) {
            unset($data['password']);
        }
        unset($data['remove_avatar']);

        $user->update($data);

        return redirect()->route($request->user()->can('viewAny', User::class) ? 'user.index' : 'home')
            ->with('success', __('messages.updated', ['resource' => 'Pengguna']));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', __('Tidak bisa menghapus akun sendiri.'));
        }

        $this->authorize('delete', $user);

        if ($user->isOwner() && User::where('roles', UserRole::Owner->value)->count() <= 1) {
            return back()->with('error', __('Owner terakhir tidak bisa dihapus.'));
        }

        // Soft delete: riwayat order kasir tetap utuh. Foto disimpan agar bisa dipulihkan.
        $user->tokens()->delete();
        $user->delete();

        return back()->with('success', __('messages.deleted', ['resource' => 'Pengguna']));
    }

    private function storeAvatar(UploadedFile $file): string
    {
        return basename($file->store('avatars', 'public'));
    }

    private function deleteAvatar(User $user): void
    {
        if ($user->avatar) {
            Storage::disk('public')->delete('avatars/'.$user->avatar);
        }
    }
}
