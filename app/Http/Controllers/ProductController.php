<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const SORTABLE = ['name', 'price', 'stock', 'created_at'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $sort = in_array($request->get('sort'), self::SORTABLE, true) ? $request->get('sort') : 'created_at';
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';

        $products = Product::with('kategori:id,name,color')
            ->withCount('orderItems')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->stock_filter === 'low', fn ($q) => $q->whereBetween('stock', [1, 4]))
            ->when($request->stock_filter === 'out', fn ($q) => $q->where('stock', 0))
            ->when($request->boolean('best_seller'), fn ($q) => $q->where('is_best_seller', true))
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('pages.products.index', compact('products', 'categories', 'sort', 'direction'));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        $product = new Product(['is_best_seller' => false, 'stock' => 0]);
        $categories = $this->categoryOptions();

        return view('pages.products.create', compact('product', 'categories'));
    }

    public function store(ProductStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request->file('image'));
        }
        // backward-compat: kolom teks lama `category` diisi nama kategori
        $data['category'] = Category::find($data['category_id'])?->name ?? 'food';

        Product::create($data);

        if ($request->boolean('save_and_new')) {
            return redirect()->route('product.create')
                ->with('success', __('Produk ditambahkan. Silakan tambah produk lain.'));
        }

        return redirect()->route('product.index')
            ->with('success', __('messages.created', ['resource' => 'Produk']));
    }

    // Tidak ada halaman detail produk — arahkan ke form edit.
    public function show(Product $product): RedirectResponse
    {
        return redirect()->route('product.edit', $product);
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        $categories = $this->categoryOptions($product->category_id);

        return view('pages.products.edit', compact('product', 'categories'));
    }

    public function update(ProductUpdateRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $this->deleteImage($product);
            $data['image'] = $this->storeImage($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($product);
            $data['image'] = null;
        }
        $data['category'] = Category::find($data['category_id'])?->name ?? $product->category;

        $product->update($data);

        return redirect()->route('product.index')
            ->with('success', __('messages.updated', ['resource' => 'Produk']));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        // order_items.product_id memakai cascadeOnDelete: menghapus produk yang sudah
        // pernah terjual akan ikut menghapus riwayat transaksinya. Jadi kita cegah.
        if ($product->orderItems()->exists()) {
            return back()->with('error', __('Produk ":name" sudah ada di riwayat pesanan dan tidak bisa dihapus. Set stok ke 0 untuk berhenti menjualnya.', ['name' => $product->name]));
        }

        $this->deleteImage($product);
        $product->delete();

        return back()->with('success', __('messages.deleted', ['resource' => 'Produk']));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        $products = Product::whereIn('id', $ids)->withCount('orderItems')->get();

        // Policy delete butuh instance model, jadi cek per produk.
        $products->each(fn (Product $p) => $this->authorize('delete', $p));

        [$blocked, $deletable] = $products->partition(fn (Product $p) => $p->order_items_count > 0);

        $deletable->each(function (Product $p) {
            $this->deleteImage($p);
            $p->delete();
        });

        $redirect = back();
        if ($deletable->isNotEmpty()) {
            $redirect->with('success', __(':count produk dihapus.', ['count' => $deletable->count()]));
        }
        if ($blocked->isNotEmpty()) {
            $redirect->with('error', __(':count produk dilewati karena sudah ada di riwayat pesanan.', ['count' => $blocked->count()]));
        }

        return $redirect;
    }

    /** Kategori aktif + kategori produk saat ini (walau sudah nonaktif). */
    private function categoryOptions(?int $currentId = null): Collection
    {
        return Category::where('is_active', true)
            ->when($currentId, fn ($q) => $q->orWhere('id', $currentId))
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name']);
    }

    private function storeImage(UploadedFile $file): string
    {
        // Simpan hanya nama file; URL dibentuk oleh accessor Product::image_url.
        return basename($file->store('products', 'public'));
    }

    private function deleteImage(Product $product): void
    {
        if ($product->image) {
            Storage::disk('public')->delete('products/'.$product->image);
        }
    }
}
