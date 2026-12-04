<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public function index()
    {
        $banners = Banner::orderBy('sort_order')->orderBy('id')->get();
        return view('admin.banners.index', compact('banners'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, 'required');
        $data['image'] = $request->file('image')->store('banners', 'public');

        Banner::create($data);
        return back()->with('success', 'Banner berhasil ditambahkan!');
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(Request $request, Banner $banner)
    {
        $data = $this->validated($request, 'nullable');
        unset($data['image']);

        $oldUpload = null;
        if ($request->hasFile('image')) {
            $oldUpload = $banner->has_photo ? $banner->image : null;
            $data['image'] = $request->file('image')->store('banners', 'public');
        }

        $banner->update($data);

        $this->deleteUnusedUpload($oldUpload);

        return redirect()->route('admin.banners.index')->with('success', 'Banner berhasil diperbarui!');
    }

    public function destroy(Banner $banner)
    {
        $upload = $banner->has_photo ? $banner->image : null;
        $banner->delete();
        $this->deleteUnusedUpload($upload);

        return back()->with('success', 'Banner berhasil dihapus.');
    }

    private function deleteUnusedUpload(?string $path): void
    {
        if ($path && Banner::where('image', $path)->doesntExist()) {
            Storage::disk('public')->delete($path);
        }
    }

    private function validated(Request $request, string $imageRule): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:500',
            'image' => $imageRule . '|image|max:2048',
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/(?![/\\\\])|https?://)#i'],
            'button_text' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer|between:0,999',
        ], ['link.regex' => 'Link harus diawali / atau http(s)://']);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
