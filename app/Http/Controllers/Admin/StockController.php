<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Search;
use App\Support\Sort;
use Illuminate\Http\Request;

class StockController extends Controller
{
    private const PER_PAGE = [20, 50, 100];

    private const LEVELS = ['empty' => 'Habis', 'low' => 'Menipis (≤5)', 'safe' => 'Aman (>5)'];

    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 20;

        $query = $this->filtered($request)->with('category');
        // Bawaan: stok paling sedikit di atas.
        [$sort, $dir] = Sort::apply($query, $request, [
            'name' => 'name', 'stock' => 'stock',
            'category' => Category::select('name')->whereColumn('categories.id', 'products.category_id')->limit(1),
        ], fn ($q) => $q->orderBy('stock'));
        $products = $query->paginate($perPage)->withQueryString();
        if ($products->isEmpty() && $products->currentPage() > 1) {
            return redirect($products->url($products->lastPage()));
        }

        $filters = $this->activeFilters($request);
        $summary = [
            'empty' => Product::where('stock', 0)->count(),
            'low' => Product::where('stock', '>', 0)->where('stock', '<=', 5)->count(),
            'safe' => Product::where('stock', '>', 5)->count(),
        ];

        return view('admin.stock.index', [
            'products' => $products, 'summary' => $summary, 'filter' => $filters['filter'] ?? 'all',
            'filters' => $filters, 'filterOptions' => $this->filterOptions(), 'perPage' => $perPage,
            'sort' => $sort, 'dir' => $dir,
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'stock' => 'required|integer|min:0|max:100000',
        ]);

        $product->update(['stock' => $request->stock]);

        return back()->with('success', "Stok \"$product->name\" diperbarui menjadi $request->stock.");
    }

    /** Atur, tambah, atau kurangi stok banyak produk sekaligus (tidak pernah di bawah 0). */
    public function bulk(Request $request)
    {
        if (is_string($request->input('ids'))) {
            $request->merge(['ids' => array_values(array_filter(explode(',', $request->input('ids')), fn ($id) => $id !== ''))]);
        }
        $data = $request->validate([
            'action' => 'required|in:set,add,subtract',
            'amount' => 'required|integer|min:0|max:100000',
            'ids' => 'required|array|max:1000',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Pilih minimal satu produk.', 'amount.required' => 'Isi jumlah stok.'], ['amount' => 'jumlah']);

        $amount = (int) $data['amount'];
        $query = Product::whereIn('id', $data['ids']);
        $done = match ($data['action']) {
            'set' => (clone $query)->where('stock', '!=', $amount)->update(['stock' => $amount]),
            'add' => $amount ? (clone $query)->increment('stock', $amount) : 0,
            'subtract' => $amount ? (clone $query)->where('stock', '>', 0)->update(['stock' => \DB::raw('CASE WHEN stock > ' . $amount . ' THEN stock - ' . $amount . ' ELSE 0 END')]) : 0,
        };
        $label = ['set' => "diatur menjadi {$amount}", 'add' => "ditambah {$amount}", 'subtract' => "dikurangi {$amount}"][$data['action']];

        return back()->with($done ? 'success' : 'error', "Stok {$done} produk {$label}.")->with('bulk_done', $done > 0);
    }

    private function filterOptions(): array
    {
        return [
            'filter' => ['Stok', self::LEVELS],
            'category' => ['Kategori', Category::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all()],
        ];
    }

    private function activeFilters(Request $request): array
    {
        $text = fn (string $key) => is_string($request->input($key)) ? trim($request->input($key)) : '';
        $options = $this->filterOptions();

        return array_filter([
            'search' => Search::term($request),
            'filter' => isset(self::LEVELS[$text('filter')]) ? $text('filter') : '',
            'category' => isset($options['category'][1][$text('category')]) ? $text('category') : '',
        ], fn ($v) => $v !== '');
    }

    private function filtered(Request $request)
    {
        $f = $this->activeFilters($request);

        return Product::query()
            ->when(isset($f['search']), fn ($q) => Search::where($q, 'name', $f['search']))
            ->when(isset($f['category']), fn ($q) => $q->where('category_id', (int) $f['category']))
            ->when(($f['filter'] ?? '') === 'empty', fn ($q) => $q->where('stock', 0))
            ->when(($f['filter'] ?? '') === 'low', fn ($q) => $q->where('stock', '>', 0)->where('stock', '<=', 5))
            ->when(($f['filter'] ?? '') === 'safe', fn ($q) => $q->where('stock', '>', 5));
    }
}
