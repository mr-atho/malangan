<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');
        if ($request->search) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        $products = $query->latest()->paginate(20)->withQueryString();
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return $this->form();
    }

    /** Form tambah produk yang sudah terisi dari produk lain. */
    public function copy(Product $product)
    {
        return $this->form($product->load('images'));
    }

    private function form(?Product $source = null)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $heroProducts = Product::inHero()->get();
        $sourceImages = $source ? $this->copyableImages($source) : [];

        return view('admin.products.create', compact('categories', 'heroProducts', 'source', 'sourceImages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'short_description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'weight' => 'nullable|string',
            'origin' => 'nullable|string|max:100',
            'images' => 'nullable|array|max:20',
            'images.*' => 'image|max:2048',
            'copy_from' => 'nullable|integer|exists:products,id',
        ], $this->imageMessages());

        $data += $this->heroData($request);
        $data['slug'] = Str::slug($request->name) . '-' . Str::random(4);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_bestseller'] = $request->boolean('is_bestseller');
        $source = isset($data['copy_from']) ? Product::find($data['copy_from']) : null;
        unset($data['images'], $data['copy_from']);

        $product = Product::create($data);

        // Salin file gambar (bukan sekadar path) agar tiap produk berdiri sendiri.
        $paths = [];
        if ($source && $request->boolean('copy_images')) {
            foreach ($this->copyableImages($source) as $path) {
                $copy = 'products/' . Str::random(40) . '.' . pathinfo($path, PATHINFO_EXTENSION);
                if (Storage::disk('public')->exists($path) && Storage::disk('public')->copy($path, $copy)) {
                    $paths[] = $copy;
                }
            }
        }
        foreach ($request->file('images', []) as $file) {
            $paths[] = $file->store('products', 'public');
        }
        foreach ($paths as $i => $path) {
            $product->images()->create(['image' => $path, 'is_primary' => false, 'sort_order' => $i + 1]);
        }
        $product->usePrimaryImage($product->images()->first());
        $product->syncHeroOrder();

        return redirect()->route('admin.products.edit', $product)->with('success', $source ? 'Salinan produk berhasil dibuat.' : 'Produk berhasil ditambahkan!');
    }

    /** Foto asli produk sumber: gambar utama lebih dulu, lalu galeri sesuai urutan. */
    private function copyableImages(Product $product): array
    {
        return collect($product->has_photo ? [$product->thumbnail] : [])
            ->merge($product->images->pluck('image'))
            ->reject(fn ($path) => Product::isPlaceholderPhoto($path))
            ->unique()->values()->all();
    }

    private function imageMessages(): array
    {
        return [
            'images.max' => 'Maksimal 20 gambar sekali unggah.',
            'images.*.image' => 'File harus berupa gambar.',
            'images.*.max' => 'Ukuran tiap gambar maksimal 2 MB.',
            'images.*.uploaded' => 'Gambar gagal diunggah. Periksa ukuran filenya.',
        ];
    }

    public function edit(Product $product)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $product->load('images');
        $heroProducts = Product::inHero()->get();
        return view('admin.products.edit', compact('product', 'categories', 'heroProducts'));
    }

    public function storeImages(Request $request, Product $product)
    {
        $request->validate([
            'images' => 'required|array|max:20',
            'images.*' => 'image|max:2048',
        ], ['images.required' => 'Pilih minimal satu gambar.'] + $this->imageMessages());

        $nextOrder = (int) $product->images()->max('sort_order') + 1;
        $first = null;
        foreach ($request->file('images') as $file) {
            $image = $product->images()->create([
                'image' => $file->store('products', 'public'),
                'is_primary' => false,
                'sort_order' => $nextOrder++,
            ]);
            $first ??= $image;
        }

        // Belum punya foto sungguhan: foto pertama langsung jadi gambar utama.
        if (! $product->has_photo) {
            $product->usePrimaryImage($first);
        }

        return back()->with('success', 'Gambar berhasil ditambahkan.');
    }

    public function setPrimaryImage(Product $product, ProductImage $image)
    {
        $product->usePrimaryImage($image);

        return back()->with('success', 'Gambar utama berhasil diubah.');
    }

    public function moveImage(Request $request, Product $product, ProductImage $image)
    {
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];

        $images = $product->images()->get()->values();
        $from = $images->search(fn ($item) => $item->is($image));
        $to = $direction === 'up' ? $from - 1 : $from + 1;

        if ($images->has($to)) {
            $images->splice($to, 0, $images->splice($from, 1)->all());
            $images->values()->each(fn ($item, $i) => $item->update(['sort_order' => $i + 1]));
        }

        return back()->with('success', 'Urutan gambar diperbarui.');
    }

    public function destroyImage(Product $product, ProductImage $image)
    {
        $path = $image->image;
        $image->delete();

        // Gambar utama dihapus: foto sungguhan berikutnya menggantikan, atau kembali ke ilustrasi.
        if ($product->thumbnail === $path) {
            $product->usePrimaryImage(
                $product->images()->get()->first(fn ($item) => ! Product::isPlaceholderPhoto($item->image))
            );
        }

        // File tetap disimpan bila masih dipakai, termasuk di riwayat pesanan.
        $inUse = ProductImage::where('image', $path)->exists()
            || Product::where('thumbnail', $path)->exists()
            || OrderItem::where('product_thumbnail', $path)->exists();
        if (! $inUse) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', 'Gambar berhasil dihapus.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'short_description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'weight' => 'nullable|string',
            'origin' => 'nullable|string|max:100',
            'thumbnail' => 'nullable|image|max:2048',
        ]);

        $data += $this->heroData($request, $product);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_bestseller'] = $request->boolean('is_bestseller');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
            $product->images()->update(['is_primary' => false]);
        }

        $product->update($data);
        $product->syncHeroOrder();
        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui!');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        Product::renumberHero();
        return back()->with('success', 'Produk berhasil dihapus.');
    }

    /** Validasi pilihan hero; batas hanya dihitung untuk produk aktif. */
    private function heroData(Request $request, ?Product $product = null): array
    {
        $request->validate(['hero_order' => 'nullable|integer|between:1,' . Product::HERO_LIMIT]);
        $isHero = $request->boolean('is_hero');

        if ($isHero && $request->boolean('is_active')) {
            $used = Product::inHero()->when($product, fn ($q) => $q->whereKeyNot($product->id))->count();
            if ($used >= Product::HERO_LIMIT) {
                throw ValidationException::withMessages([
                    'is_hero' => 'Hero sudah berisi ' . Product::HERO_LIMIT . ' produk. Keluarkan salah satu dulu.',
                ]);
            }
        }

        return ['is_hero' => $isHero, 'hero_order' => (int) $request->input('hero_order', 1) ?: 1];
    }
}
