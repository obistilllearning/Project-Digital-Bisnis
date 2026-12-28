<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    // Catatan: authorizeResource() tidak tersedia di Laravel 11+, jadi tiap action
    // memanggil $this->authorize() secara eksplisit (lihat Step 09).

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);

        $view = $request->get('view') === 'list' ? 'list' : 'grid';

        $categories = Category::withCount('products')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->when(
                $request->get('sort') === 'name',
                fn ($q) => $q->orderBy('name', $request->get('direction') === 'desc' ? 'desc' : 'asc'),
                fn ($q) => $q->orderBy('sort_order')->orderBy('name'),
            )
            ->paginate(20)
            ->withQueryString();

        return view('pages.categories.index', compact('categories', 'view'));
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        $category = new Category([
            'icon' => 'tag',
            'color' => '#3B82F6',
            'is_active' => true,
            'sort_order' => (int) Category::max('sort_order') + 1,
        ]);

        return view('pages.categories.create', compact('category'));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        Category::create($request->validated());

        return redirect()->route('categories.index')
            ->with('success', __('messages.created', ['resource' => 'Kategori']));
    }

    // Tidak ada halaman detail kategori — arahkan ke form edit.
    public function show(Category $category): RedirectResponse
    {
        return redirect()->route('categories.edit', $category);
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('pages.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect()->route('categories.index')
            ->with('success', __('messages.updated', ['resource' => 'Kategori']));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->products()->exists()) {
            return back()->with('error', __('Kategori tidak bisa dihapus karena masih memiliki produk.'));
        }

        $category->delete();

        return back()->with('success', __('messages.deleted', ['resource' => 'Kategori']));
    }
}
