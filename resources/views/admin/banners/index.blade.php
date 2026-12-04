@extends('admin.layout')
@section('title', 'Manajemen Banner')

@section('admin-content')
<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
        <h3 class="h-card font-display text-navy mb-5">Tambah Banner Baru</h3>
        <x-admin.banner-form />
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="h-card font-display text-navy">Daftar Banner</h3>
        </div>
        <div class="divide-y divide-gray-50">
            @forelse($banners as $banner)
            <div class="p-5 flex flex-wrap sm:flex-nowrap items-start gap-4">
                <div class="w-20 h-14 rounded-xl overflow-hidden bg-gray-100 flex-shrink-0">
                    <img src="{{ $banner->image_url }}" alt="" class="w-full h-full object-cover">
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-sm text-gray-800">{{ $banner->title }}</p>
                    @if($banner->subtitle)<p class="text-xs text-gray-500 truncate">{{ $banner->subtitle }}</p>@endif
                    <span class="text-xs px-2 py-0.5 rounded-full mt-1 inline-block {{ $banner->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $banner->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    <span class="text-xs text-gray-500 ml-1">Urutan {{ $banner->sort_order }}</span>
                </div>
                <div class="flex gap-2 flex-shrink-0">
                    <a href="{{ route('admin.banners.edit', $banner) }}" class="btn-xs">Edit</a>
                    <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Hapus banner?')">
                        @csrf @method('DELETE')
                        <button class="btn-xs btn-xs-danger">Hapus</button>
                    </form>
                </div>
            </div>
            @empty
            <p class="text-center py-10 text-sm text-gray-400">Belum ada banner</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
