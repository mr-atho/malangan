<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Support\HomeContent;

class HomeController extends Controller
{
    /** Jumlah kartu maksimal per tab kategori di beranda. */
    private const PRODUCTS_PER_TAB = 8;

    public function index()
    {
        $banners = Banner::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->withCount('activeProducts')->get()
            ->each(fn ($category) => $category->setRelation('activeProducts', $category->activeProducts()
                ->orderByDesc('is_bestseller')->orderByDesc('is_featured')->latest()->orderByDesc('id')
                ->limit(self::PRODUCTS_PER_TAB)->get()
                ->each->setRelation('category', $category->withoutRelations())));
        $featuredProducts = Product::where('is_active', true)->where('is_featured', true)->with('category')->latest()->take(8)->get();
        $bestsellerProducts = Product::where('is_active', true)->where('is_bestseller', true)->with('category')->latest()->take(8)->get();

        // Pilihan admin; bila kosong, satu produk unggulan per kategori.
        $heroProducts = Product::inHero()->with('category')->take(Product::HERO_LIMIT)->get();
        if ($heroProducts->isEmpty()) {
            $heroProducts = $featuredProducts->unique('category_id')->take(Product::HERO_LIMIT)->values();
        }

        $quality = HomeContent::quality();
        $sentra = HomeContent::sentra();
        $qualityProduct = $quality['product_id']
            ? Product::where('is_active', true)->with('category')->find($quality['product_id'])
            : null;

        return view('home', compact('quality', 'sentra', 'qualityProduct', 'banners', 'categories', 'heroProducts', 'featuredProducts', 'bestsellerProducts'));
    }
}
