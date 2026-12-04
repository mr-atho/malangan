<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $urls = collect([
            ['loc' => route('home')],
            ['loc' => route('products.index')],
        ])
            ->concat(Category::where('is_active', true)->whereHas('activeProducts')->orderBy('sort_order')->get()
                ->map(fn ($c) => ['loc' => route('products.index', ['category' => $c->slug])]))
            ->concat(Product::where('is_active', true)->orderBy('id')->get(['slug', 'updated_at'])
                ->map(fn ($p) => ['loc' => route('products.show', $p->slug), 'lastmod' => $p->updated_at?->toAtomString()]))
            ->concat(Page::where('is_active', true)->orderBy('id')->get(['slug', 'updated_at'])
                ->map(fn ($p) => ['loc' => route('pages.show', $p->slug), 'lastmod' => $p->updated_at?->toAtomString()]));

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
