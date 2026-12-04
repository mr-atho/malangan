@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotifications()->count();
    $latest = $user->unreadNotifications()->latest()->take(5)->get();
    $menuItem = 'flex items-center gap-3 w-full px-4 py-2.5 text-sm hover:bg-[var(--surface)] text-left';
@endphp
<div class="flex items-center gap-1 sm:gap-2">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="h-10 px-3 rounded-full text-sm font-semibold text-navy hover:bg-[var(--surface)] flex items-center gap-1.5" aria-label="Lihat toko (tab baru)">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M14 4h6v6m0-6L10 14M18 13v5a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h5"/></svg>
        <span class="hidden sm:inline">Lihat Toko</span>
    </a>

    {{-- Notifikasi --}}
    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
        <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true"
                aria-label="Notifikasi{{ $unreadCount ? ', ' . $unreadCount . ' belum dibaca' : '' }}"
                class="relative w-10 h-10 rounded-full text-navy hover:bg-[var(--surface)] flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            @if($unreadCount)<span class="absolute top-1 right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-xs font-bold leading-[18px] text-center">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
        </button>
        <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden z-40">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <p class="font-semibold text-sm">Notifikasi</p>
                @if($unreadCount)<span class="text-xs text-gray-500">{{ $unreadCount }} belum dibaca</span>@endif
            </div>
            <ul class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                @forelse($latest as $notif)
                <li>
                    <a href="{{ isset($notif->data['order_id']) ? route('admin.orders.show', $notif->data['order_id']) : route('admin.notifications.index') }}" class="block px-4 py-3 hover:bg-[var(--surface)]">
                        <p class="text-sm font-semibold line-clamp-2">{{ $notif->data['message'] ?? 'Notifikasi baru' }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                    </a>
                </li>
                @empty
                <li class="px-4 py-8 text-center text-sm text-gray-500">Tidak ada notifikasi baru</li>
                @endforelse
            </ul>
            <a href="{{ route('admin.notifications.index') }}" class="block px-4 py-3 text-sm font-semibold text-navy text-center border-t border-gray-100 hover:bg-[var(--surface)]">Lihat semua notifikasi</a>
        </div>
    </div>

    {{-- Akun --}}
    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
        <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" aria-label="Menu akun {{ $user->name }}"
                class="flex items-center gap-2 h-10 pl-1 pr-1 sm:pr-3 rounded-full hover:bg-[var(--surface)]">
            <span class="w-8 h-8 rounded-full bg-navy text-white flex items-center justify-center text-sm font-bold">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
            <span class="hidden md:block text-sm font-semibold max-w-[140px] truncate">{{ $user->name }}</span>
            <svg class="hidden sm:block w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden z-40">
            <div class="px-4 py-3 bg-[var(--surface)]">
                <p class="text-sm font-semibold truncate">{{ $user->name }}</p>
                <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
            </div>
            <a href="{{ route('profile.edit') }}" class="{{ $menuItem }}">Profil Saya</a>
            <a href="{{ route('admin.settings.edit') }}" class="{{ $menuItem }}">Pengaturan</a>
            <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100">
                @csrf
                <button class="{{ $menuItem }} text-red-600 hover:!bg-red-50">Keluar</button>
            </form>
        </div>
    </div>
</div>
