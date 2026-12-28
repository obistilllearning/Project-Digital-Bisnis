<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromoRequest;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromoController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Promo::class);

        $now = now();
        $promos = Promo::withCount('orders')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('code', 'like', '%'.$request->q.'%')))
            ->when($request->status === 'live', fn ($q) => $q->live($now))
            ->when($request->status === 'inactive', fn ($q) => $q->where('active', false))
            ->when($request->status === 'scheduled', fn ($q) => $q->where('active', true)->where('starts_at', '>', $now))
            ->when($request->status === 'expired', fn ($q) => $q->where('active', true)->where('ends_at', '<', $now))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('pages.promos.index', compact('promos'));
    }

    public function create(): View
    {
        $this->authorize('create', Promo::class);

        return view('pages.promos.create', ['promo' => new Promo(['type' => Promo::TYPE_PERCENT, 'active' => true, 'min_subtotal' => 0])]);
    }

    public function store(PromoRequest $request): RedirectResponse
    {
        $this->authorize('create', Promo::class);

        Promo::create($request->validated());

        return redirect()->route('promo.index')->with('success', __('messages.created', ['resource' => 'Promo']));
    }

    public function edit(Promo $promo): View
    {
        $this->authorize('update', $promo);

        return view('pages.promos.edit', compact('promo'));
    }

    public function update(PromoRequest $request, Promo $promo): RedirectResponse
    {
        $this->authorize('update', $promo);

        $promo->update($request->validated());

        return redirect()->route('promo.index')->with('success', __('messages.updated', ['resource' => 'Promo']));
    }

    public function toggle(Promo $promo): RedirectResponse
    {
        $this->authorize('update', $promo);

        $promo->update(['active' => ! $promo->active]);

        return back()->with('success', $promo->active
            ? __('Promo ":name" diaktifkan.', ['name' => $promo->name])
            : __('Promo ":name" dinonaktifkan.', ['name' => $promo->name]));
    }

    public function destroy(Promo $promo): RedirectResponse
    {
        $this->authorize('delete', $promo);

        if ($promo->orders()->exists()) {
            return back()->with('error', __('Promo tidak bisa dihapus karena sudah dipakai di pesanan. Nonaktifkan saja.'));
        }

        $promo->delete();

        return back()->with('success', __('messages.deleted', ['resource' => 'Promo']));
    }
}
