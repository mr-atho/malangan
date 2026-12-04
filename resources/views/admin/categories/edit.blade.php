@extends('admin.layout')
@section('title', 'Edit Kategori')

@section('back', route('admin.categories.index'))
@section('back_label', 'daftar kategori')
@section('subtitle')
    {{ $category->icon }} {{ $category->name }} · {{ $category->products_count }} produk
@endsection
@section('actions')<a href="{{ route('products.index', ['category' => $category->slug]) }}" target="_blank" rel="noopener" class="btn-ghost">Lihat di toko</a>@endsection

@section('admin-content')
<div class="max-w-2xl">
    <x-card>
        <x-admin.category-form :category="$category" />
    </x-card>
</div>
@endsection
