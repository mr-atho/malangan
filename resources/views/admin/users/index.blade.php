@extends('admin.layout')
@section('title', 'Pengguna')

@section('subtitle')
    {{ number_format($users->total(), 0, ',', '.') }} pengguna{{ collect(request()->only(['search', 'verified', 'orders', 'role']))->filter(fn ($v) => is_string($v) && $v !== '')->isNotEmpty() ? ' sesuai filter' : '' }}
@endsection

@section('admin-content')
@php
    $keep = fn (array $values) => route('admin.users.index', $values + ($perPage !== 20 ? ['per_page' => $perPage] : []));
    $rows = $users->reject(fn ($u) => $u->id === auth()->id())->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values();
@endphp

@if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

<x-admin.bulk-select scope="users" noun="pengguna" :action="route('admin.users.bulk')" :rows="$rows" :filters="$filters"
    :matching-count="$deletableCount" :can-match-all="$filters && $users->hasPages()"
    delete-note="Tindakan ini permanen. Admin dan pengguna yang punya pesanan atau ulasan otomatis dilewati."
    :actions="[
        'verify' => ['label' => 'Tandai terverifikasi', 'note' => 'Email dianggap sah tanpa kode OTP.'],
        'make_customer' => ['label' => 'Jadikan Customer', 'note' => 'Akses panel admin akan dicabut.'],
        'make_admin' => ['label' => 'Jadikan Admin', 'note' => 'Mereka mendapat akses penuh ke panel admin. Yang belum terverifikasi dilewati.'],
    ]">
    <x-admin.list-card>
        <x-slot:toolbar>
            <x-admin.filter-bar route="admin.users.index" :filters="$filters" :options="$filterOptions" :per-page="$perPage" placeholder="Cari nama atau email" />
        </x-slot:toolbar>
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100">
                    <x-admin.select-all />
                    <x-admin.sort-th column="name" label="Pengguna" :sort="$sort" :dir="$dir" class="px-2 py-3.5 font-semibold text-gray-600" />
                    <x-admin.sort-th column="verified" label="Verifikasi" first-dir="desc" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell" />
                    <x-admin.sort-th column="role" label="Role" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden sm:table-cell" />
                    <x-admin.sort-th column="orders" label="Pesanan" align="center" first-dir="desc" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell" />
                    <x-admin.sort-th column="spent" label="Total Belanja" align="right" first-dir="desc" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden xl:table-cell" />
                    <x-admin.sort-th column="joined" label="Bergabung" first-dir="desc" :sort="$sort" :dir="$dir" class="px-4 py-3.5 font-semibold text-gray-600 hidden xl:table-cell" />
                    <th class="relative px-4 py-3.5"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                @php $isSelf = $user->id === auth()->id(); @endphp
                <tr class="transition-colors" @unless($isSelf) :class="has({{ $user->id }}) ? 'bg-[var(--surface)]' : 'hover:bg-gray-50'" @endunless>
                    <x-admin.select-row :id="$user->id" :name="$user->name" :disabled="$isSelf" />
                    <td class="px-2 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-[var(--sun)] hidden sm:flex items-center justify-center font-bold text-navy text-sm flex-shrink-0">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</div>
                            <div class="min-w-0 max-w-[130px] min-[400px]:max-w-[190px] sm:max-w-[240px]">
                                <p class="font-semibold text-gray-800 truncate" title="{{ $user->name }}">{{ $user->name }}@if($isSelf) <span class="text-xs font-normal text-gray-500">(Anda)</span>@endif</p>
                                <p class="text-xs text-gray-500 truncate" title="{{ $user->email }}">{{ $user->email }}</p>
                                <p class="md:hidden text-xs mt-0.5 {{ $user->email_verified_at ? 'text-emerald-700' : 'text-red-700' }}">{{ $user->email_verified_at ? 'Terverifikasi' : 'Belum terverifikasi' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold whitespace-nowrap {{ $user->email_verified_at ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ $user->email_verified_at ? 'Terverifikasi' : 'Belum' }}</span>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold {{ $user->role === 'admin' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600' }}">{{ $user->role === 'admin' ? 'Admin' : 'Customer' }}</span>
                    </td>
                    <td class="px-4 py-3 text-center font-semibold text-gray-700 hidden md:table-cell">{{ $user->orders_count }}</td>
                    <td class="px-4 py-3 text-right text-gray-700 whitespace-nowrap hidden xl:table-cell">Rp {{ number_format($user->orders_sum_total ?? 0, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap hidden xl:table-cell">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2 justify-end">
                            <x-admin.action icon="view" label="Detail" :href="route('admin.users.show', $user)" />
                            <x-admin.action icon="edit" label="Edit" :href="route('admin.users.edit', $user)" />
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-14 text-gray-500">
                    <p class="text-2xl mb-2" aria-hidden="true">👤</p>
                    <p>Tidak ada pengguna ditemukan</p>
                    @if($filters)<a href="{{ $keep([]) }}" class="btn-ghost mt-4">Reset filter</a>@endif
                </td></tr>
                @endforelse
            </tbody>
        </table>
        <x-slot:footer>
        @if($users->total() > 0)
            {{ $users->links() }}
            <x-admin.per-page route="admin.users.index" :filters="$filters" :per-page="$perPage" />
        @endif
        </x-slot:footer>
    </x-admin.list-card>
</x-admin.bulk-select>
@endsection
