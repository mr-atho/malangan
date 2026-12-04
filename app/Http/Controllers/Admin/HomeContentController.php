<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\HomeContent;
use Illuminate\Http\Request;

class HomeContentController extends Controller
{
    public function edit()
    {
        return view('admin.home-content.edit', [
            'quality' => HomeContent::quality(),
            'sentra' => HomeContent::sentra(),
            'products' => Product::where('is_active', true)
                ->orWhere('id', HomeContent::quality()['product_id'])
                ->orderBy('name')->get(['id', 'name', 'is_active']),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(['name', 'slug']),
        ]);
    }

    public function update(Request $request)
    {
        if (is_string($title = $request->input('quality.title'))) {
            $request->merge(['quality' => ['title' => preg_replace("/\r\n?/", "\n", trim($title))] + (array) $request->input('quality')]);
        }

        $link = ['required', 'string', 'max:255', 'regex:#^(/(?![/\\\\])|https?://)#i'];
        $data = $request->validate([
            'quality.title' => 'required|string|max:60',
            'quality.text_left' => 'nullable|string|max:200',
            'quality.text_right' => 'nullable|string|max:200',
            'quality.product_id' => 'nullable|integer|exists:products,id',
            'quality.marquee' => 'required|string|max:30',
            'sentra.title' => 'required|string|max:40',
            'sentra.items' => 'nullable|array|max:' . HomeContent::MAX_SENTRA,
            'sentra.items.*.place' => 'required|string|max:40',
            'sentra.items.*.info' => 'nullable|string|max:80',
            'sentra.items.*.link' => $link,
        ], [
            'sentra.items.*.place.required' => 'Nama sentra wajib diisi.',
            'sentra.items.*.link.required' => 'Tautan sentra wajib diisi.',
            'sentra.items.*.link.regex' => 'Tautan harus diawali / atau http(s)://',
            'sentra.items.max' => 'Maksimal ' . HomeContent::MAX_SENTRA . ' sentra.',
        ], [
            'quality.title' => 'judul', 'quality.marquee' => 'teks pita', 'sentra.title' => 'judul sentra',
        ]);

        $quality = $data['quality'];
        $quality['product_id'] = isset($quality['product_id']) ? (int) $quality['product_id'] : null;
        HomeContent::save('quality', $quality);
        HomeContent::save('sentra', [
            'title' => $data['sentra']['title'],
            'items' => array_values(array_map(fn ($item) => [
                'place' => $item['place'], 'info' => $item['info'] ?? '', 'link' => $item['link'],
            ], $data['sentra']['items'] ?? [])),
        ]);

        return back()->with('success', 'Isi beranda berhasil disimpan.');
    }
}
