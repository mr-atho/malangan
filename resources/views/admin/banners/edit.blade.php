@extends('admin.layout')
@section('title', 'Edit Banner')

@section('back', route('admin.banners.index'))
@section('back_label', 'daftar banner')
@section('subtitle', $banner->title)

@section('admin-content')
<div class="max-w-2xl">
    <x-card><x-admin.banner-form :banner="$banner" /></x-card>
</div>
@endsection
