<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategoryRedirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return redirect()->route('admin.categories.index');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category = Category::create($data);
        // Alamat ini dipakai kategori baru, jadi tidak lagi dialihkan ke kategori lain.
        CategoryRedirect::where('old_slug', $category->slug)->delete();
        return back()->with('success', 'Kategori berhasil ditambahkan!');
    }

    public function edit(Category $category)
    {
        $category->loadCount('products');
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);
        // Alamat hanya berubah bila diubah sendiri; alamat lama dialihkan (301) agar tautan & hasil Google tetap jalan.
        $data['slug'] = $request->validate([
            'slug' => ['sometimes', 'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category->id)],
        ], [
            'slug.required' => 'Alamat tidak boleh kosong.',
            'slug.regex' => 'Alamat hanya boleh huruf kecil, angka, dan tanda hubung (contoh: makanan-kuliner).',
            'slug.unique' => 'Alamat ini sudah dipakai kategori lain.',
        ])['slug'] ?? $category->slug;
        $oldSlug = $category->slug;
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $oldImage = null;
        if ($request->hasFile('image')) {
            $oldImage = $category->image;
            $data['image'] = $request->file('image')->store('categories', 'public');
        } elseif ($request->boolean('remove_image')) {
            $oldImage = $category->image;
            $data['image'] = null;
        }

        DB::transaction(function () use ($category, $data, $oldSlug) {
            $category->update($data);
            if ($oldSlug !== $category->slug) {
                CategoryRedirect::where('old_slug', $category->slug)->delete();
                CategoryRedirect::updateOrCreate(['old_slug' => $oldSlug], ['category_id' => $category->id]);
            }
        });
        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui!');
    }

    public function destroy(Category $category)
    {
        // Menghapus kategori ikut menghapus produknya (foreign key), jadi dicegah selama masih ada produk.
        if ($count = $category->products()->count()) {
            return back()->with('error', "Kategori {$category->name} masih berisi {$count} produk. Pindahkan atau hapus produknya dulu.");
        }

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }
        $category->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:100|unique:categories,name' . ($category ? ',' . $category->id : ''),
            'description' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:1024',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|min:0|max:65535',
        ], ['name.unique' => 'Nama kategori sudah dipakai.']);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
