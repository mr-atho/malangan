@props(['title', 'back' => null])
{{-- Kerangka halaman akun pelanggan: menu samping + isi. --}}
@php
    $user = auth()->user();
    $menu = [
        ['Pesanan Saya', route('orders.index'), request()->routeIs('orders.*'), 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['Profil Saya', route('profile.edit'), request()->routeIs('profile.*'), 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ['Keranjang', route('cart.index'), false, 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
    ];
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-10 grid lg:grid-cols-[270px_minmax(0,1fr)] gap-6 lg:gap-10 items-start">
    <aside class="bg-[var(--surface)] rounded-[36px] p-5 lg:p-6 lg:sticky lg:top-24 min-w-0">
        <div class="flex items-center gap-3">
            <span class="w-14 h-14 shrink-0 rounded-full bg-navy text-white flex items-center justify-center font-display font-extrabold text-xl">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
            <div class="min-w-0">
                <p class="font-display font-extrabold truncate">{{ $user->name }}</p>
                <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
            </div>
        </div>
        <nav aria-label="Menu akun" class="mt-5 flex lg:flex-col gap-2 overflow-x-auto no-scrollbar">
            @foreach($menu as [$label, $href, $active, $icon])
            <a href="{{ $href }}" @if($active) aria-current="page" @endif class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ $active ? 'bg-navy text-white' : 'bg-white text-navy hover:bg-[var(--sun)]' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/></svg>{{ $label }}
            </a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap text-red-600 hover:bg-red-50">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>Keluar
                </button>
            </form>
        </nav>
    </aside>
    <div class="min-w-0">
        @if($back)<a href="{{ $back }}" class="inline-block text-sm font-semibold text-navy hover:text-gold mb-3">← Kembali</a>@endif
        <x-page-title>{{ $title }}</x-page-title>
        {{ $slot }}
    </div>
</div>
