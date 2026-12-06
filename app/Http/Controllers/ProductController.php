<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Support\Search;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // Abaikan parameter yang bukan teks (mis. ?search[]=x).
        $input = collect(['category', 'search', 'min_price', 'max_price', 'sort'])
            ->mapWithKeys(fn ($key) => [$key => is_string($request->query($key)) ? trim($request->query($key)) : ''])->all();
        foreach (['min_price', 'max_price'] as $key) {
            $input[$key] = is_numeric($input[$key]) ? $input[$key] : '';
        }
        $page = $request->query('page');
        $request->query->replace(array_filter($input, fn ($value) => $value !== '') + (is_string($page) ? ['page' => $page] : []));

        $currentCategory = $input['category'] !== ''
            ? Category::where('slug', $input['category'])->where('is_active', true)->first()
            : null;

        // Alamat kategori yang sudah diganti: alihkan permanen ke alamat barunya.
        if ($input['category'] !== '' && ! $currentCategory
            && ($moved = \App\Models\CategoryRedirect::where('old_slug', $input['category'])->with('category')->first())?->category) {
            return redirect()->route('products.index', ['category' => $moved->category->slug] + $request->query(), 301);
        }

        $query = Product::where('is_active', true)->with('category')
            ->when($input['category'] !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $input['category'])))
            ->when($input['search'] !== '', fn ($q) => Search::where($q, 'name', $input['search']))
            ->when($input['min_price'] !== '', fn ($q) => $q->where('price', '>=', $input['min_price']))
            ->when($input['max_price'] !== '', fn ($q) => $q->where('price', '<=', $input['max_price']));

        match ($input['sort']) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('views'),
            default => $query->latest(),
        };

        $products = $query->orderByDesc('id')->paginate(12)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->withCount('activeProducts')->get();
        $seo = $this->seo($input, $currentCategory, $products);

        return view('products.index', compact('products', 'categories', 'currentCategory', 'seo'));
    }

    /** Hasil saring/urut tidak diindeks; kategori dan halaman bernomor punya canonical sendiri. */
    private function seo(array $input, ?Category $category, $products): array
    {
        $page = $products->currentPage();
        $filtered = $input['search'] !== '' || $input['min_price'] !== '' || $input['max_price'] !== '' || $input['sort'] !== '';
        $unknownCategory = $input['category'] !== '' && ! $category;

        return [
            'title' => ($category?->name ?? 'Semua Produk Khas Malang') . ($page > 1 ? " - Halaman {$page}" : ''),
            'description' => $category
                ? Str::limit(Str::squish(strip_tags($category->description ?: "Koleksi {$category->name} dari pengrajin lokal Malang Raya.")), 155)
                : 'Katalog lengkap oleh-oleh khas Malang: makanan, batik, topeng, kerajinan, kopi, dan souvenir langsung dari pengrajin lokal.',
            'canonical' => route('products.index', array_filter(['category' => $category?->slug, 'page' => $page > 1 ? $page : null])),
            'robots' => $filtered || $unknownCategory || $products->isEmpty() ? 'noindex,follow' : 'index,follow,max-image-preview:large',
        ];
    }

    public function show(string $slug)
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->with(['category', 'images', 'reviews.user'])->firstOrFail();
        // Jumlah dilihat tidak mengubah updated_at (dipakai lastmod sitemap).
        Product::withoutTimestamps(fn () => $product->increment('views'));

        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->take(4)->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
