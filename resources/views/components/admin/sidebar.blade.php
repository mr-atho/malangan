@php
    $user = auth()->user();
    $emptyStock = \App\Models\Product::where('stock', 0)->count();
    $unread = $user->unreadNotifications()->count();
    // [route, pola aktif, label, ikon, [jumlah, keterangan]]
    $groups = [
        'Ringkasan' => [
            ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', null],
            ['admin.notifications.index', 'admin.notifications.*', 'Notifikasi', 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', [$unread, 'belum dibaca']],
        ],
        'Penjualan' => [
            ['admin.orders.index', 'admin.orders.*', 'Pesanan', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', null],
            ['admin.users.index', 'admin.users.*', 'Pengguna', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', null],
        ],
        'Katalog' => [
            ['admin.products.index', 'admin.products.*', 'Produk', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', null],
            ['admin.categories.index', 'admin.categories.*', 'Kategori', 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z', null],
            ['admin.stock.index', 'admin.stock.*', 'Stok', 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4', [$emptyStock, 'produk habis']],
        ],
        'Tampilan' => [
            ['admin.banners.index', 'admin.banners.*', 'Banner', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z', null],
            ['admin.pages.index', 'admin.pages.*', 'Halaman', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', null],
        ],
        'Sistem' => [
            ['admin.settings.edit', 'admin.settings.*', 'Pengaturan', 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4', null],
        ],
    ];
@endphp
{{-- Sidebar admin; `open` (menu ponsel) berasal dari layout. --}}
<aside id="admin_sidebar" class="bg-navy text-white w-64 flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-30 transition-transform duration-200 ease-in-out lg:visible lg:relative lg:translate-x-0 lg:inset-auto"
       :class="open ? 'translate-x-0' : '-translate-x-full invisible'" aria-label="Menu admin">
    <div class="h-16 flex-shrink-0 flex items-center gap-1 pl-5 pr-2 border-b border-white/20">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0 flex-1 rounded-xl" aria-label="malangan.com, panel admin">
            @php $logo = \App\Models\Setting::logoUrl(true); @endphp
            @if($logo)
                <span class="min-w-0 leading-tight">
                    {{-- Tanpa logo terang, logo utama diberi latar putih agar terbaca di sidebar gelap. --}}
                    <span class="{{ \App\Models\Setting::get('logo_light') ? '' : 'bg-white rounded-lg px-2 py-1' }} inline-flex"><img src="{{ $logo }}" alt="" class="h-7 max-w-[150px] w-auto object-contain"></span>
                    <span class="block text-xs text-white/90 mt-0.5">Panel Admin</span>
                </span>
            @else
                <img src="{{ asset('images/icon.svg') }}" alt="" class="w-10 h-10 rounded-xl ring-2 ring-white/40 flex-shrink-0">
                <span class="min-w-0 leading-tight">
                    <span class="block font-display font-extrabold text-base lg:text-[17px] whitespace-nowrap">malangan<span class="text-[var(--cta)]">.com</span></span>
                    <span class="block text-xs text-white/90">Panel Admin</span>
                </span>
            @endif
        </a>
        <button type="button" @click="open = false" aria-label="Tutup menu" class="lg:hidden w-10 h-10 rounded-full hover:bg-white/15 flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <nav class="flex-1 min-h-0 overflow-y-auto px-3 py-4 space-y-5" aria-label="Navigasi admin">
        @foreach($groups as $group => $items)
        <div>
            <p class="px-3 mb-1 text-xs font-semibold text-white/85">{{ $group }}</p>
            <ul class="space-y-0.5">
                @foreach($items as [$route, $match, $label, $icon, $badge])
                @php $active = request()->routeIs($match); @endphp
                <li>
                    <a href="{{ route($route) }}" @if($active) aria-current="page" @endif class="sidebar-link {{ $active ? 'active' : '' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon }}"/></svg>
                        <span class="flex-1 truncate">{{ $label }}</span>
                        @if($badge && $badge[0] > 0)<span class="min-w-[1.5rem] px-1.5 py-0.5 rounded-full bg-[var(--cta)] text-[var(--ink)] text-xs font-bold text-center">{{ $badge[0] > 99 ? '99+' : $badge[0] }}<span class="sr-only"> {{ $badge[1] }}</span></span>@endif
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endforeach
    </nav>

    <div class="flex-shrink-0 border-t border-white/20 p-3 flex items-center gap-3">
        <span class="w-9 h-9 ml-2 flex-shrink-0 bg-white text-navy rounded-full flex items-center justify-center font-bold text-sm">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1 leading-tight">
            <p class="text-sm font-semibold truncate">{{ $user->name }}</p>
            <p class="text-xs text-white/90 truncate" title="{{ $user->email }}">{{ $user->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button aria-label="Keluar" title="Keluar" class="w-10 h-10 rounded-full hover:bg-white/15 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </button>
        </form>
    </div>
</aside>
