@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('robots', 'noindex,nofollow')

@section('content')
<x-account-layout title="Pesanan Saya">
    <x-search-bar :action="route('orders.index')" placeholder="Cari no. pesanan atau nama produk"
                  :reset-url="route('orders.index', array_filter(['status' => $status]))" class="mb-4">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    </x-search-bar>
    <div class="flex gap-2 overflow-x-auto no-scrollbar mb-6">
        @foreach(['' => 'Semua'] + \App\Models\Order::STATUSES as $value => $label)
        <a href="{{ route('orders.index', array_filter(['status' => $value, 'search' => $term])) }}" @if($status === $value) aria-current="true" @endif
           class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ $status === $value ? 'bg-navy text-white' : 'bg-[var(--surface)] text-navy hover:bg-[var(--sun)]' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($orders->isEmpty())
        <x-empty-state emoji="📦" :title="$term ? 'Tidak ada pesanan yang cocok' : ($status ? 'Tidak ada pesanan di status ini' : 'Belum ada pesanan')"
            description="Mulai belanja dan temukan produk khas Malang favoritmu!"
            actionLabel="Belanja Sekarang" actionHref="{{ route('products.index') }}" />
    @else
        <div class="space-y-5">
            @foreach($orders as $order)<x-order-card :order="$order" />@endforeach
        </div>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
</x-account-layout>
@endsection
