@extends('admin.layout')
@section('title', 'Edit Banner')

@section('admin-content')
<div class="max-w-2xl">
    <a href="{{ route('admin.banners.index') }}" class="text-sm text-gray-500 hover:text-navy mb-5 inline-block">← Kembali ke banner</a>
    <x-card><x-admin.banner-form :banner="$banner" /></x-card>
</div>
@endsection
