@extends('admin.layout')
@section('title', 'Buat Pesanan')

@section('back', route('admin.orders.index'))
@section('back_label', 'daftar pesanan')
@section('subtitle', 'Untuk pembeli yang datang ke toko atau memesan lewat WhatsApp')

@section('admin-content')
@php
    $oldItems = collect(old('items', []))->filter(fn ($i) => filled($i['product_id'] ?? null))
        ->map(fn ($i) => ['product_id' => (int) $i['product_id'], 'quantity' => max(1, (int) ($i['quantity'] ?? 1))])->values();
    $state = [
        'products' => $products,
        'customers' => $customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'email' => $c->email, 'phone' => $c->phone]),
        'items' => $oldItems,
        'customerType' => old('customer_type', 'guest'),
        'createAccount' => (bool) old('create_account'),
        'userId' => old('user_id') ? (int) old('user_id') : null,
        'name' => old('shipping_name', ''),
        'phone' => old('shipping_phone', ''),
        'shippingType' => old('shipping_type', 'pickup'),
        'shippingCost' => old('shipping_cost', ''),
        'discountType' => old('discount_type', 'amount'),
        'discountValue' => old('discount_value', ''),
    ];
@endphp

@if($errors->any())
    <div role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm mb-4">
        <p class="font-semibold">Pesanan belum bisa disimpan:</p>
        <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form action="{{ route('admin.orders.store') }}" method="POST" class="grid lg:grid-cols-3 gap-6 items-start"
      x-data="adminOrderForm(@js($state))">
    @csrf

    <div class="lg:col-span-2 space-y-5 min-w-0">

        {{-- Pembeli --}}
        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Pembeli</h3>
            <div class="flex flex-wrap gap-2 mb-4" role="radiogroup" aria-label="Jenis pembeli">
                <label class="cursor-pointer">
                    <input type="radio" name="customer_type" value="guest" x-model="customerType" class="sr-only peer">
                    <span class="inline-block px-4 py-1.5 rounded-full text-sm font-medium border border-gray-200 peer-checked:bg-navy peer-checked:text-white peer-checked:border-navy">Pembeli langsung</span>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="customer_type" value="member" x-model="customerType" class="sr-only peer">
                    <span class="inline-block px-4 py-1.5 rounded-full text-sm font-medium border border-gray-200 peer-checked:bg-navy peer-checked:text-white peer-checked:border-navy">Pelanggan terdaftar</span>
                </label>
            </div>

            <div x-show="customerType === 'member'" x-cloak class="mb-4">
                <label class="field-label" for="customer_search">Cari pelanggan *</label>
                <input type="hidden" name="user_id" :value="customerType === 'member' ? userId : ''">
                <div class="relative">
                    <input id="customer_search" type="search" class="field" x-model="customerQuery" placeholder="Nama, email, atau HP"
                           autocomplete="off" @focus="customerOpen = true" @click.outside="customerOpen = false" @keydown.escape="customerOpen = false">
                    <ul x-show="customerOpen && customerMatches.length" x-cloak class="absolute z-20 mt-1 w-full max-h-64 overflow-auto bg-white border border-gray-200 rounded-xl shadow-lg text-sm">
                        <template x-for="c in customerMatches" :key="c.id">
                            <li><button type="button" class="w-full text-left px-4 py-2 hover:bg-gray-50" @click="pickCustomer(c)">
                                <span class="font-medium text-gray-800" x-text="c.name"></span>
                                <span class="block text-xs text-gray-400" x-text="[c.email, c.phone].filter(Boolean).join(' · ')"></span>
                            </button></li>
                        </template>
                    </ul>
                </div>
                <p class="text-xs mt-1" :class="customer ? 'text-emerald-600' : 'text-gray-400'"
                   x-text="customer ? 'Dipilih: ' + customer.name + ' — konfirmasi dikirim ke ' + customer.email : 'Belum ada pelanggan dipilih'"></p>
                @error('user_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="field-label" for="shipping_name">Nama pembeli *</label>
                    <input id="shipping_name" name="shipping_name" x-model="name" required maxlength="255" class="field">
                </div>
                <div>
                    <label class="field-label" for="shipping_phone">Nomor HP *</label>
                    <input id="shipping_phone" name="shipping_phone" x-model="phone" required maxlength="20" type="tel" class="field" placeholder="0812-…">
                </div>
                <div class="sm:col-span-2" x-show="customerType === 'guest'" x-cloak>
                    <label class="field-label" for="customer_email" x-text="createAccount ? 'Email *' : 'Email (opsional)'">Email (opsional)</label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" class="field @error('customer_email') border-red-300 @enderror"
                           :required="customerType === 'guest' && createAccount" placeholder="Kalau diisi, pembeli dikirimi email konfirmasi dan kabar status">
                    @error('customer_email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    <label class="flex items-start gap-2 cursor-pointer mt-3">
                        <input type="checkbox" name="create_account" value="1" x-model="createAccount" class="accent-navy w-4 h-4 mt-0.5">
                        <span class="text-sm text-gray-700"><span class="font-medium">Buatkan akun</span><span class="block text-xs text-gray-400">Akun dibuat dengan email ini. Pembeli menerima tautan untuk membuat password sendiri (berlaku 7 hari), lalu bisa melihat pesanan ini di akunnya.</span></span>
                    </label>
                </div>
            </div>
        </x-card>

        {{-- Produk --}}
        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Produk</h3>
            <div class="relative mb-4">
                <label class="sr-only" for="product_search">Cari produk</label>
                <input id="product_search" type="search" class="field" x-model="productQuery" placeholder="Cari produk untuk ditambahkan…"
                       autocomplete="off" @focus="productOpen = true" @click.outside="productOpen = false" @keydown.escape="productOpen = false"
                       @keydown.enter.prevent="productMatches[0] && addProduct(productMatches[0])">
                <ul x-show="productOpen && productQuery && productMatches.length" x-cloak class="absolute z-20 mt-1 w-full max-h-72 overflow-auto bg-white border border-gray-200 rounded-xl shadow-lg text-sm">
                    <template x-for="p in productMatches" :key="p.id">
                        <li><button type="button" class="w-full flex justify-between gap-3 text-left px-4 py-2 hover:bg-gray-50" @click="addProduct(p)">
                            <span class="font-medium text-gray-800" x-text="p.name"></span>
                            <span class="text-xs text-gray-400 whitespace-nowrap" x-text="rupiah(p.price) + ' · stok ' + p.stock"></span>
                        </button></li>
                    </template>
                </ul>
                <p x-show="productOpen && productQuery && !productMatches.length" x-cloak class="text-xs text-gray-400 mt-1">Tidak ada produk aktif dengan stok yang cocok.</p>
            </div>

            <div class="divide-y divide-gray-100">
                <template x-for="(item, i) in items" :key="item.product_id">
                    <div class="flex flex-wrap items-center gap-3 py-3">
                        <input type="hidden" :name="`items[${i}][product_id]`" :value="item.product_id">
                        <div class="flex-1 min-w-[10rem]">
                            <p class="font-medium text-sm text-gray-800" x-text="product(item).name"></p>
                            <p class="text-xs text-gray-400" x-text="rupiah(product(item).price) + ' · stok ' + product(item).stock"></p>
                        </div>
                        <label class="sr-only" :for="`qty_${i}`">Jumlah</label>
                        <input :id="`qty_${i}`" type="number" min="1" :max="product(item).stock" :name="`items[${i}][quantity]`" x-model.number="item.quantity" class="field !w-24 text-center">
                        <p class="w-28 text-right font-semibold text-navy text-sm" x-text="rupiah(product(item).price * (item.quantity || 0))"></p>
                        <button type="button" class="w-8 h-8 rounded-full text-gray-400 hover:text-red-600 hover:bg-red-50" @click="items.splice(i, 1)" :aria-label="'Hapus ' + product(item).name">✕</button>
                        <p x-show="item.quantity > product(item).stock" class="w-full text-xs text-red-500">Melebihi stok.</p>
                    </div>
                </template>
                <p x-show="!items.length" class="text-sm text-gray-400 py-3">Belum ada produk. Cari lalu pilih produk di atas.</p>
            </div>
        </x-card>

        {{-- Pengiriman --}}
        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Pengiriman</h3>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="field-label" for="shipping_type">Cara terima *</label>
                    <select id="shipping_type" name="shipping_type" x-model="shippingType" class="field">
                        <option value="pickup">Ambil di Toko</option>
                        <option value="local">Kirim Dalam Kota Malang</option>
                        <option value="outside">Kirim Luar Kota</option>
                    </select>
                </div>
                <div x-show="shippingType !== 'pickup'" x-cloak>
                    <label class="field-label" for="shipping_cost">Ongkos kirim (Rp)</label>
                    <input id="shipping_cost" name="shipping_cost" type="number" min="0" x-model="shippingCost" class="field" placeholder="0">
                </div>
                <template x-if="shippingType !== 'pickup'">
                    <div class="sm:col-span-2 grid sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="field-label" for="shipping_address">Alamat *</label>
                            <textarea id="shipping_address" name="shipping_address" rows="2" required class="field resize-none">{{ old('shipping_address') }}</textarea>
                        </div>
                        <div>
                            <label class="field-label" for="shipping_city">Kota *</label>
                            <input id="shipping_city" name="shipping_city" required value="{{ old('shipping_city', 'Malang') }}" class="field">
                        </div>
                        <div>
                            <label class="field-label" for="shipping_province">Provinsi *</label>
                            <input id="shipping_province" name="shipping_province" required value="{{ old('shipping_province', 'Jawa Timur') }}" class="field">
                        </div>
                        <div>
                            <label class="field-label" for="shipping_postal_code">Kode pos *</label>
                            <input id="shipping_postal_code" name="shipping_postal_code" required maxlength="10" value="{{ old('shipping_postal_code') }}" class="field">
                        </div>
                    </div>
                </template>
            </div>
        </x-card>

        <x-card>
            <label class="field-label" for="notes">Catatan</label>
            <textarea id="notes" name="notes" rows="2" maxlength="500" class="field resize-none" placeholder="Opsional, tampil di detail pesanan">{{ old('notes') }}</textarea>
        </x-card>
    </div>

    {{-- Ringkasan --}}
    <div class="lg:sticky lg:top-6 space-y-5 min-w-0">
        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Pembayaran</h3>
            <label class="field-label" for="payment_method">Metode *</label>
            <select id="payment_method" name="payment_method" class="field mb-3">
                @foreach(['store' => 'Bayar di Toko', 'transfer' => 'Transfer Bank', 'cod' => 'COD (Bayar di Tempat)'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('payment_method', 'store') === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="flex items-start gap-2 cursor-pointer">
                <input type="checkbox" name="is_paid" value="1" @checked(old('is_paid')) class="accent-navy w-4 h-4 mt-0.5">
                <span class="text-sm text-gray-700"><span class="font-medium">Sudah dibayar</span><span class="block text-xs text-gray-400">Pesanan langsung berstatus Diproses. Kalau belum, mulai dari Menunggu Pembayaran.</span></span>
            </label>
        </x-card>

        <x-card>
            <h3 class="h-card font-display text-navy mb-4">Diskon</h3>
            <div class="flex gap-2">
                <label class="sr-only" for="discount_value">Besar diskon</label>
                <input id="discount_value" name="discount_value" type="number" min="0" :max="discountType === 'percent' ? 100 : null" step="any" x-model="discountValue" class="field" placeholder="0">
                <label class="sr-only" for="discount_type">Jenis diskon</label>
                <select id="discount_type" name="discount_type" x-model="discountType" class="field !w-24">
                    <option value="amount">Rp</option>
                    <option value="percent">%</option>
                </select>
            </div>
            <div x-show="Number(discountValue) > 0" x-cloak class="mt-3">
                <label class="field-label" for="discount_note">Alasan diskon *</label>
                <input id="discount_note" name="discount_note" value="{{ old('discount_note') }}" maxlength="255" class="field" placeholder="Contoh: pelanggan tetap" :required="Number(discountValue) > 0">
            </div>
            <p class="text-xs text-gray-400 mt-2">Harga produk tetap tercatat utuh; diskon tampil sebagai potongan.</p>
        </x-card>

        <x-card>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between text-gray-600"><span>Subtotal</span><span x-text="rupiah(subtotal)"></span></div>
                <div class="flex justify-between text-gray-600" x-show="discount > 0"><span>Diskon</span><span x-text="'− ' + rupiah(discount)"></span></div>
                <div class="flex justify-between text-gray-600"><span>Ongkos Kirim</span><span x-text="shippingType === 'pickup' ? 'Gratis' : rupiah(shipping)"></span></div>
                <div class="flex justify-between font-bold text-navy text-base pt-2 border-t border-gray-100"><span>Total</span><span x-text="rupiah(total)"></span></div>
                <p x-show="discount > subtotal" class="text-xs text-red-500">Diskon melebihi subtotal.</p>
            </div>
            <button type="submit" class="btn-primary w-full justify-center mt-5" :disabled="!items.length">Buat Pesanan</button>
            <p class="text-xs text-gray-400 mt-2">Stok langsung berkurang. Pembeli dengan akun atau email mendapat email konfirmasi.</p>
        </x-card>
    </div>
</form>

<script>
    function adminOrderForm(s) {
        return {
            ...s,
            customerQuery: '', customerOpen: false, productQuery: '', productOpen: false,
            init() {
                if (this.customer) this.customerQuery = this.customer.name;
            },
            get customer() { return this.customers.find(c => c.id === this.userId) || null; },
            get customerMatches() {
                const q = this.customerQuery.toLowerCase().trim();
                return this.customers.filter(c => !q || [c.name, c.email, c.phone].some(v => (v || '').toLowerCase().includes(q))).slice(0, 20);
            },
            pickCustomer(c) {
                this.userId = c.id; this.customerQuery = c.name; this.customerOpen = false;
                this.name = c.name; if (c.phone) this.phone = c.phone;
            },
            get productMatches() {
                const q = this.productQuery.toLowerCase().trim();
                const chosen = this.items.map(i => i.product_id);
                return this.products.filter(p => !chosen.includes(p.id) && p.name.toLowerCase().includes(q)).slice(0, 20);
            },
            addProduct(p) {
                this.items.push({ product_id: p.id, quantity: 1 });
                this.productQuery = ''; this.productOpen = false;
            },
            product(item) { return this.products.find(p => p.id === item.product_id) || { name: 'Produk tidak tersedia', price: 0, stock: 0 }; },
            get subtotal() { return this.items.reduce((t, i) => t + this.product(i).price * (Number(i.quantity) || 0), 0); },
            get discount() {
                const v = Number(this.discountValue) || 0;
                return Math.round(this.discountType === 'percent' ? this.subtotal * v / 100 : v);
            },
            get shipping() { return this.shippingType === 'pickup' ? 0 : (Number(this.shippingCost) || 0); },
            get total() { return Math.max(0, this.subtotal - this.discount) + this.shipping; },
            rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); },
        };
    }
</script>
@endsection
