<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use App\Support\Search;
use App\Support\Sort;
use App\Support\StagedUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const PER_PAGE = [20, 50, 100];

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 20;
        $query = $this->filtered($request)->with('category');
        [$sort, $dir] = Sort::apply($query, $request, [
            'name' => 'name', 'price' => 'price', 'stock' => 'stock', 'created' => 'created_at',
            'category' => Category::select('name')->whereColumn('categories.id', 'products.category_id')->limit(1),
        ]);
        $products = $query->paginate($perPage)->withQueryString();
        if ($products->isEmpty() && $products->currentPage() > 1) {
            return redirect($products->url($products->lastPage()));
        }

        return view('admin.products.index', [
            'products' => $products,
            'perPage' => $perPage,
            'filters' => $this->activeFilters($request),
            'filterOptions' => $this->filterOptions(),
            'matchingCount' => $this->filtered($request)->count(),
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function bulk(Request $request)
    {
        if (is_string($request->input('ids'))) {
            $request->merge(['ids' => array_values(array_filter(explode(',', $request->input('ids')), fn ($id) => $id !== ''))]);
        }
        $data = $request->validate([
            'action' => 'required|in:delete,delete_matching,activate,deactivate',
            'ids' => 'required_unless:action,delete_matching|array|max:1000',
            'ids.*' => 'integer',
            'confirm_count' => 'required_if:action,delete_matching|integer',
        ], ['ids.required_unless' => 'Pilih minimal satu produk.', 'ids.max' => 'Maksimal 1.000 produk sekali proses.']);

        if ($data['action'] === 'delete_matching') {
            $query = $this->filtered($request);
            if (! $this->activeFilters($request) || $query->count() !== (int) $data['confirm_count']) {
                return back()->with('error', 'Jumlah produk berubah. Periksa daftar lalu ulangi.');
            }
        } else {
            $query = Product::whereIn('id', $data['ids']);
        }

        $done = match ($data['action']) {
            // Hapus per model agar perilakunya sama dengan hapus satu produk.
            'delete', 'delete_matching' => $query->get()->each->delete()->count(),
            'activate' => (clone $query)->where('is_active', false)->update(['is_active' => true]),
            'deactivate' => (clone $query)->where('is_active', true)->update(['is_active' => false]),
        };
        Product::renumberHero();

        $verb = str_starts_with($data['action'], 'delete') ? 'dihapus' : 'diperbarui';
        $skipped = $data['action'] === 'delete_matching' ? 0 : count(array_unique($data['ids'])) - $done;

        return back()->with($done ? 'success' : 'error', "{$done} produk {$verb}." . ($skipped ? " {$skipped} dilewati." : ''))->with('bulk_done', $done > 0);
    }

    private function filterOptions(): array
    {
        return [
            'category' => ['Kategori', Category::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all()],
            'status' => ['Status', ['active' => 'Aktif', 'inactive' => 'Nonaktif']],
        ];
    }

    private function activeFilters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->input($key)) ? trim($request->input($key)) : '';
        $options = $this->filterOptions();

        return array_filter([
            'search' => Search::term($request),
            'category' => isset($options['category'][1][$text('category')]) ? $text('category') : '',
            'status' => isset($options['status'][1][$text('status')]) ? $text('status') : '',
        ], fn ($v) => $v !== '');
    }

    private function filtered(Request $request)
    {
        $f = $this->activeFilters($request);

        return Product::query()
            ->when(isset($f['search']), fn ($q) => Search::where($q, 'name', $f['search']))
            ->when(isset($f['category']), fn ($q) => $q->where('category_id', (int) $f['category']))
            ->when(isset($f['status']), fn ($q) => $q->where('is_active', $f['status'] === 'active'));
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
            'uploads' => 'nullable|array|max:20',
            'uploads.*' => 'nullable|string',
            'copy_from' => 'nullable|integer|exists:products,id',
        ], $this->imageMessages());

        $data += $this->heroData($request);
        $data['slug'] = Str::slug($request->name) . '-' . Str::random(4);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_bestseller'] = $request->boolean('is_bestseller');
        $source = isset($data['copy_from']) ? Product::find($data['copy_from']) : null;
        unset($data['images'], $data['uploads'], $data['copy_from']);
        // Foto yang sudah terunggah saat mengisi form; dipindah sebelum produk dibuat agar tidak ada produk setengah jadi.
        $uploaded = StagedUpload::claim($request->input('uploads', []), $request->user());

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
        array_push($paths, ...$uploaded);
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

        $this->attachImages($product, array_map(fn ($file) => $file->store('products', 'public'), $request->file('images')));

        return $this->imagesResponse($request, $product, 'Gambar berhasil ditambahkan.');
    }

    public function setPrimaryImage(Request $request, Product $product, ProductImage $image)
    {
        $product->usePrimaryImage($image);

        return $this->imagesResponse($request, $product, 'Gambar utama berhasil diubah.');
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

        return $this->imagesResponse($request, $product, 'Urutan gambar diperbarui.');
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image)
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

        return $this->imagesResponse($request, $product, 'Gambar berhasil dihapus.');
    }

    /** Tambahkan foto di akhir galeri; produk tanpa foto sungguhan memakai foto pertama sebagai gambar utama. */
    private function attachImages(Product $product, array $paths): void
    {
        if (! $paths) {
            return;
        }
        $nextOrder = (int) $product->images()->max('sort_order') + 1;
        $first = null;
        foreach ($paths as $path) {
            $image = $product->images()->create(['image' => $path, 'is_primary' => false, 'sort_order' => $nextOrder++]);
            $first ??= $image;
        }
        if (! $product->fresh()->has_photo) {
            $product->usePrimaryImage($first);
        }
    }

    /** Daftar gambar untuk panel Gambar Produk (dipakai ulang oleh aksi tanpa muat ulang halaman). */
    public static function imagesPayload(Product $product): array
    {
        $product->refresh()->load('images');

        return $product->images->values()->map(fn (ProductImage $img) => [
            'id' => $img->id,
            'url' => $img->url,
            'primary' => $product->thumbnail === $img->image,
            'sample' => Product::isPlaceholderPhoto($img->image),
            'move' => route('admin.products.images.move', [$product, $img]),
            'makePrimary' => route('admin.products.images.primary', [$product, $img]),
            'destroy' => route('admin.products.images.destroy', [$product, $img]),
        ])->all();
    }

    private function imagesResponse(Request $request, Product $product, string $message)
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message, 'images' => self::imagesPayload($product)]);
        }

        return back()->with('success', $message);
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
            'uploads' => 'nullable|array|max:20',
            'uploads.*' => 'nullable|string',
        ]);
        unset($data['uploads']);
        $uploaded = StagedUpload::claim($request->input('uploads', []), $request->user());

        $data += $this->heroData($request, $product);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_bestseller'] = $request->boolean('is_bestseller');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
            $product->images()->update(['is_primary' => false]);
        }

        $product->update($data);
        $this->attachImages($product, $uploaded);
        $product->syncHeroOrder();

        // Tetap di halaman edit supaya hasil (termasuk foto baru) langsung terlihat.
        return redirect()->route('admin.products.edit', $product)->with('success', 'Produk berhasil diperbarui!' . ($uploaded ? ' ' . count($uploaded) . ' foto ditambahkan.' : ''));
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
