<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\StagedUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Unggah satu foto langsung saat dipilih; form produk nanti hanya mengirim path-nya. */
class ImageUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(
            ['image' => 'required|file|image|mimes:jpeg,png,webp,gif|max:2048'],
            [
                'image.required' => 'Foto gagal terkirim. Periksa ukurannya (maks 2 MB).',
                'image.uploaded' => 'Foto gagal terkirim. Periksa ukurannya (maks 2 MB).',
                'image.image' => 'File harus berupa gambar.',
                'image.mimes' => 'Gunakan JPG, PNG, WEBP, atau GIF.',
                'image.max' => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $path = StagedUpload::store($request->file('image'), $request->user());

        return response()->json(['path' => $path, 'url' => asset('storage/' . $path)], 201);
    }
}
