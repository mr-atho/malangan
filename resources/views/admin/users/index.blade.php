@extends('admin.layout')
@section('title', 'Manajemen Pengguna')

@section('admin-content')

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="h-card font-display text-navy">Pengguna Terdaftar</h2>
        <p class="text-sm text-gray-500 mt-0.5">Total {{ $users->total() }} pengguna</p>
    </div>
</div>

{{-- Filter --}}
<div class="mb-6">
    <x-search-bar action="{{ route('admin.users.index') }}"
                  placeholder="Cari nama atau email..."
                  :reset-url="request()->hasAny(['search','role','verified','orders','per_page']) ? route('admin.users.index') : null">
        <x-slot:append>
            <select name="role" class="select-admin w-44">
                <option value="">Semua Role</option>
                <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Customer</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
            <select name="verified" aria-label="Status verifikasi" class="select-admin w-48">
                <option value="">Semua Verifikasi</option>
                <option value="0" @selected(request('verified') === '0')>Belum Terverifikasi</option>
                <option value="1" @selected(request('verified') === '1')>Terverifikasi</option>
            </select>
            <select name="orders" aria-label="Status pesanan" class="select-admin w-44">
                <option value="">Semua Pesanan</option>
                <option value="0" @selected(request('orders') === '0')>Tanpa Pesanan</option>
                <option value="1" @selected(request('orders') === '1')>Punya Pesanan</option>
            </select>
            <select name="per_page" aria-label="Jumlah per halaman" class="select-admin w-36">
                @foreach($perPageOptions as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} / halaman</option>@endforeach
            </select>
        </x-slot:append>
    </x-search-bar>
</div>

@if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

<div x-data="{
        ids: [], page: @js($users->pluck('id')->reject(fn ($id) => $id === auth()->id())->values()), action: 'delete',
        labels: { delete: 'Hapus', verify: 'Tandai terverifikasi', make_customer: 'Jadikan customer', make_admin: 'Jadikan ADMIN' },
        get all() { return this.page.length > 0 && this.ids.length === this.page.length },
        toggle() { this.ids = this.all ? [] : [...this.page] }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <form method="POST" action="{{ route('admin.users.bulk') }}" class="flex flex-wrap items-center gap-2"
              @submit="if (! confirm(labels[action] + ' ' + ids.length + ' pengguna terpilih?')) $event.preventDefault()">
            @csrf
            <template x-for="id in ids" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <span class="text-sm font-semibold" aria-live="polite"><span x-text="ids.length">0</span> dipilih</span>
            <select name="action" x-model="action" aria-label="Aksi massal" class="select-admin !w-52">
                <option value="delete">Hapus</option>
                <option value="verify">Tandai terverifikasi</option>
                <option value="make_customer">Jadikan Customer</option>
                <option value="make_admin">Jadikan Admin</option>
            </select>
            <button class="btn-primary disabled:opacity-40 disabled:cursor-not-allowed" :disabled="! ids.length" disabled>Terapkan</button>
        </form>
        @if($deletableCount > 0 && request()->hasAny(['search', 'role', 'verified', 'orders']))
        <form method="POST" action="{{ route('admin.users.bulk') }}" data-count="{{ $deletableCount }}"
              onsubmit="return prompt('Semua ' + this.dataset.count + ' pengguna sesuai filter akan dihapus permanen. Ketik HAPUS untuk melanjutkan.') === 'HAPUS'">
            @csrf
            <input type="hidden" name="action" value="delete_matching">
            <input type="hidden" name="confirm_count" value="{{ $deletableCount }}">
        @foreach(['search', 'role', 'verified', 'orders'] as $key)
            @if(is_string(request($key)) && request($key) !== '')<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif
        @endforeach
            <button class="btn-danger">Hapus semua hasil filter ({{ $deletableCount }})</button>
        </form>
        @endif
    </div>
    <p class="text-xs text-gray-500 mb-4">Akun admin dan pengguna yang punya pesanan atau ulasan tidak ikut terhapus massal. Akun Anda sendiri tidak bisa dipilih.</p>

<div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-100">
                <th class="pl-5 py-3.5 w-10"><input type="checkbox" :checked="all" @change="toggle()" aria-label="Pilih semua di halaman ini" class="w-4 h-4 rounded"></th>
                <th class="text-left px-4 py-3.5 font-semibold text-gray-600">Pengguna</th>
                <th class="text-left px-4 py-3.5 font-semibold text-gray-600 hidden sm:table-cell">Telepon</th>
                <th class="text-center px-4 py-3.5 font-semibold text-gray-600">Role</th>
                <th class="text-center px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell">Pesanan</th>
                <th class="text-right px-4 py-3.5 font-semibold text-gray-600 hidden lg:table-cell">Total Belanja</th>
                <th class="text-left px-4 py-3.5 font-semibold text-gray-600 hidden lg:table-cell">Bergabung</th>
                <th class="px-4 py-3.5"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($users as $user)
            <tr class="hover:bg-gray-50/60 transition-colors">
                <td class="pl-5 py-4">
                    @if($user->id !== auth()->id())
                    <input type="checkbox" value="{{ $user->id }}" x-model.number="ids" aria-label="Pilih {{ $user->name }}" class="w-4 h-4 rounded">
                    @endif
                </td>
                <td class="px-4 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full icon-bg-navy flex items-center justify-center font-bold text-navy text-sm flex-shrink-0">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-800 truncate">{{ $user->name }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $user->email }}</p>
                            @unless($user->email_verified_at)<span class="inline-block mt-1 text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700">Belum verifikasi</span>@endunless
                        </div>
                    </div>
                </td>
                <td class="px-4 py-4 text-gray-500 hidden sm:table-cell">{{ $user->phone ?? '—' }}</td>
                <td class="px-4 py-4 text-center">
                    @if($user->role === 'admin')
                        <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 font-semibold">Admin</span>
                    @else
                        <span class="inline-block text-xs px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 font-medium">Customer</span>
                    @endif
                </td>
                <td class="px-4 py-4 text-center font-semibold text-gray-700 hidden md:table-cell">{{ $user->orders_count }}</td>
                <td class="px-4 py-4 text-right text-gray-700 hidden lg:table-cell">
                    Rp {{ number_format($user->orders_sum_total ?? 0, 0, ',', '.') }}
                </td>
                <td class="px-4 py-4 text-gray-400 text-xs hidden lg:table-cell">{{ $user->created_at->format('d M Y') }}</td>
                <td class="px-4 py-4">
                    <div class="flex items-center gap-2 justify-end">
                        <a href="{{ route('admin.users.show', $user) }}"
                           class="btn-xs">
                            Detail
                        </a>
                        <a href="{{ route('admin.users.edit', $user) }}"
                           class="btn-xs">
                            Edit
                        </a>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center py-12 text-gray-400">
                    <p class="text-2xl mb-2">👤</p>
                    <p>Tidak ada pengguna ditemukan</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($users->hasPages())
    <div class="px-6 py-4 border-t border-gray-100">
        {{ $users->links() }}
    </div>
    @endif
</div>
</div>

@endsection
