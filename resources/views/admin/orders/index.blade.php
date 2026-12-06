@extends('admin.layout')
@section('title', 'Pesanan')

@section('subtitle', number_format($orders->total(), 0, ',', '.') . ' pesanan')
@section('actions')<a href="{{ route('admin.orders.create') }}" class="btn-primary whitespace-nowrap"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg> Buat Pesanan</a>@endsection

@section('admin-content')
@php
    $rows = $orders->map(fn ($o) => ['id' => $o->id, 'name' => $o->order_number . ' · ' . $o->shipping_name])->values();
    $filters = array_filter(['search' => \App\Support\Search::term(request()), 'status' => is_string(request('status')) && isset(\App\Models\Order::STATUSES[request('status')]) ? request('status') : '']);
@endphp

@if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

<x-admin.bulk-select scope="orders" noun="pesanan" :action="route('admin.orders.bulk')" :rows="$rows" :filters="$filters" :deletable="false"
    :actions="collect(\App\Models\Order::STATUSES)->except('pending')->map(fn ($label, $status) => [
        'label' => $status === 'cancelled' ? 'Batalkan pesanan' : 'Jadikan ' . $label,
        'note' => 'Pelanggan mendapat email dan notifikasi untuk tiap pesanan yang statusnya berubah. Pesanan yang sudah berstatus ' . $label . ' dilewati.',
        'danger' => $status === 'cancelled',
    ])->all()">
<x-admin.list-card>
    <x-slot:toolbar>
    <x-search-bar :action="route('admin.orders.index')" placeholder="Cari no. pesanan, nama, HP, atau email"
                  :reset-url="route('admin.orders.index', array_filter(['status' => request('status')]))">
        @if(is_string(request('status')) && request('status') !== '')<input type="hidden" name="status" value="{{ request('status') }}">@endif
    </x-search-bar>
    <div class="flex gap-2 flex-wrap" aria-label="Filter status">
        @foreach([''=>'Semua', 'pending'=>'Menunggu', 'processing'=>'Diproses', 'shipped'=>'Dikirim', 'delivered'=>'Terkirim', 'cancelled'=>'Dibatalkan'] as $val => $label)
        <a href="{{ route('admin.orders.index', array_filter(['status' => $val, 'search' => \App\Support\Search::term(request())])) }}" class="px-4 py-1.5 rounded-full text-sm font-medium border transition-colors {{ request('status')===$val ? 'bg-navy text-white border-navy' : 'bg-white text-gray-600 border-gray-200 hover:border-navy' }}">{{ $label }}</a>
        @endforeach
    </div>
    </x-slot:toolbar>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <x-admin.select-all />
                <x-admin.sort-th column="number" label="No. Pesanan" :sort="$sort" :dir="$dir" class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase" />
                <x-admin.sort-th column="customer" label="Pelanggan" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase hidden md:table-cell" />
                <x-admin.sort-th column="total" label="Total" first-dir="desc" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase" />
                <x-admin.sort-th column="status" label="Status" align="center" :sort="$sort" :dir="$dir" class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase" />
                <th class="text-right px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($orders as $order)
            <tr :class="has({{ $order->id }}) ? 'bg-[var(--surface)]' : 'hover:bg-gray-50'">
                <x-admin.select-row :id="$order->id" :name="$order->order_number" />
                <td class="px-5 py-3.5">
                    <p class="font-semibold text-gray-800">{{ $order->order_number }}</p>
                    <p class="text-xs text-gray-400">{{ $order->created_at->format('d M Y') }}</p>
                </td>
                <td class="px-4 py-3.5 hidden md:table-cell">
                    <p class="font-medium text-gray-700">{{ $order->shipping_name }}</p>
                    <p class="text-xs text-gray-400">{{ $order->contact_email }}@if($order->created_by) <span class="ml-1 px-1.5 py-0.5 rounded-full bg-[var(--surface)] text-navy font-semibold">Admin</span>@endif</p>
                </td>
                <td class="px-4 py-3.5 font-bold text-navy">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                <td class="px-4 py-3.5 text-center">
                    <x-status-badge :status="$order->status">{{ $order->status_label }}</x-status-badge>
                </td>
                <td class="px-5 py-3.5 text-right">
                    <x-admin.action icon="view" label="Detail" :href="route('admin.orders.show', $order)" />
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-12 text-gray-400">{{ request('search') || request('status') ? 'Tidak ada pesanan yang cocok' : 'Tidak ada pesanan' }}</td></tr>
            @endforelse
        </tbody>
    </table>
    <x-slot:footer>{{ $orders->links() }}</x-slot:footer>
</x-admin.list-card>
</x-admin.bulk-select>
@endsection
