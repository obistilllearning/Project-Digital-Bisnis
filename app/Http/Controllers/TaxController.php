<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaxRequest;
use App\Models\Tax;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tax::class);

        $now = now();
        $taxes = Tax::withCount('orders')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->status === 'live', fn ($q) => $q->live($now))
            ->when($request->status === 'inactive', fn ($q) => $q->where('active', false))
            ->when($request->status === 'scheduled', fn ($q) => $q->where('active', true)->where('starts_at', '>', $now))
            ->when($request->status === 'expired', fn ($q) => $q->where('active', true)->where('ends_at', '<', $now))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('pages.taxes.index', compact('taxes'));
    }

    public function create(): View
    {
        $this->authorize('create', Tax::class);

        return view('pages.taxes.create', ['tax' => new Tax(['type' => Tax::TYPE_PERCENT, 'active' => true, 'min_subtotal' => 0])]);
    }

    public function store(TaxRequest $request): RedirectResponse
    {
        $this->authorize('create', Tax::class);

        Tax::create($request->validated());

        return redirect()->route('tax.index')->with('success', __('messages.created', ['resource' => 'Pajak']));
    }

    public function edit(Tax $tax): View
    {
        $this->authorize('update', $tax);

        return view('pages.taxes.edit', compact('tax'));
    }

    public function update(TaxRequest $request, Tax $tax): RedirectResponse
    {
        $this->authorize('update', $tax);

        $tax->update($request->validated());

        return redirect()->route('tax.index')->with('success', __('messages.updated', ['resource' => 'Pajak']));
    }

    public function toggle(Tax $tax): RedirectResponse
    {
        $this->authorize('update', $tax);

        $tax->update(['active' => ! $tax->active]);

        return back()->with('success', $tax->active
            ? __('Pajak ":name" diaktifkan.', ['name' => $tax->name])
            : __('Pajak ":name" dinonaktifkan.', ['name' => $tax->name]));
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        $this->authorize('delete', $tax);

        if ($tax->orders()->exists()) {
            return back()->with('error', __('Pajak tidak bisa dihapus karena sudah dipakai di pesanan. Nonaktifkan saja.'));
        }

        $tax->delete();

        return back()->with('success', __('messages.deleted', ['resource' => 'Pajak']));
    }
}
