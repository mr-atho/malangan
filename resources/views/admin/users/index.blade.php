@extends('admin.layout')
@section('title', 'Manajemen Pengguna')

@section('admin-content')
@php
    $text = fn ($key) => is_string(request($key)) ? trim(request($key)) : '';
    $filterOptions = [
        'verified' => ['Verifikasi', ['0' => 'Belum terverifikasi', '1' => 'Terverifikasi']],
        'orders' => ['Pesanan', ['0' => 'Tanpa pesanan', '1' => 'Punya pesanan']],
        'role' => ['Role', ['customer' => 'Customer', 'admin' => 'Admin']],
    ];
    $filters = array_filter(['search' => $text('search')] + array_map(fn ($key) => isset($filterOptions[$key][1][$text($key)]) ? $text($key) : '', array_combine(array_keys($filterOptions), array_keys($filterOptions))), fn ($v) => $v !== '');
    $keep = fn (array $values) => route('admin.users.index', $values + ($perPage !== 20 ? ['per_page' => $perPage] : []));
    $rows = $users->reject(fn ($u) => $u->id === auth()->id())->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values();
    $storageKey = 'users-select:' . auth()->id() . ':' . json_encode($filters);
@endphp

<div x-data="userPicker" data-config="{{ json_encode(['key' => $storageKey, 'rows' => $rows, 'matching' => $deletableCount, 'total' => $users->total(), 'done' => (bool) session('bulk_done')]) }}" @keydown.escape.window="closeModal()">

    <div class="mb-5">
        <h2 class="h-card text-navy">Pengguna Terdaftar</h2>
        <p class="text-sm text-gray-500 mt-0.5">{{ number_format($users->total(), 0, ',', '.') }} pengguna{{ $filters ? ' sesuai filter' : '' }}</p>
    </div>

    @if($errors->any())<p role="alert" class="bg-red-50 text-red-700 rounded-2xl px-4 py-3 text-sm font-semibold mb-4">{{ $errors->first() }}</p>@endif

    {{-- Cari & filter: pilihan langsung diterapkan --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white rounded-3xl border border-gray-100 shadow-sm p-4 mb-4">
        @if($perPage !== 20)<input type="hidden" name="per_page" value="{{ $perPage }}">@endif
        <div class="grid sm:grid-cols-3 xl:grid-cols-[minmax(0,1fr)_repeat(3,190px)] gap-3">
            <div class="relative sm:col-span-3 xl:col-span-1">
                <label for="user_search" class="sr-only">Cari nama atau email</label>
                <input id="user_search" type="search" name="search" value="{{ $text('search') }}" placeholder="Cari nama atau email, lalu Enter" class="field !pr-14">
                <button aria-label="Cari" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-[var(--cta)] hover:bg-[var(--cta-dk)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </div>
            @foreach($filterOptions as $key => [$label, $options])
            <div>
                <label for="filter_{{ $key }}" class="sr-only">{{ $label }}</label>
                <select id="filter_{{ $key }}" name="{{ $key }}" class="select-admin" onchange="this.form.submit()">
                    <option value="">{{ $label }}: Semua</option>
                    @foreach($options as $value => $name)<option value="{{ $value }}" @selected(($filters[$key] ?? null) === (string) $value)>{{ $name }}</option>@endforeach
                </select>
            </div>
            @endforeach
        </div>
        @if($filters)
        <div class="flex flex-wrap items-center gap-2 mt-3">
            <span class="text-xs text-gray-500">Filter aktif:</span>
            @foreach($filters as $key => $value)
            @php $chip = $key === 'search' ? '"' . $value . '"' : $filterOptions[$key][1][$value]; @endphp
            <a href="{{ $keep(array_diff_key($filters, [$key => 1])) }}" aria-label="Hapus filter {{ $chip }}" class="inline-flex items-center gap-1.5 max-w-full rounded-full bg-[var(--surface)] border border-[var(--sun)] px-3 py-1 text-xs font-semibold text-navy hover:border-[var(--navy)]"><span class="truncate">{{ $chip }}</span> <span aria-hidden="true">✕</span></a>
            @endforeach
            <a href="{{ $keep([]) }}" class="text-xs font-semibold text-gray-500 underline hover:text-navy">Reset</a>
        </div>
        @endif
    </form>

    {{-- Bilah aksi: hanya muncul saat ada yang dipilih --}}
    <div x-show="count" x-cloak x-transition.opacity class="sticky top-0 z-20 mb-4 rounded-3xl bg-navy text-white shadow-lg px-4 sm:px-5 py-3" role="region" aria-label="Aksi massal">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <button type="button" @click="clear()" aria-label="Batalkan pilihan" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center">✕</button>
            <p class="font-semibold text-sm" aria-live="polite">
                <span x-text="count"></span> dipilih<span x-show="! matchingMode && elsewhere" class="font-normal" x-text="' (' + elsewhere + ' di halaman lain)'"></span>
            </p>
            <div class="flex gap-2 sm:ml-auto overflow-x-auto no-scrollbar order-last sm:order-none w-full sm:w-auto" x-show="! matchingMode">
                <button type="button" class="btn-xs !px-4 !py-2" @click="ask('verify')">Tandai terverifikasi</button>
                <button type="button" class="btn-xs !px-4 !py-2" @click="ask('make_customer')">Jadikan Customer</button>
                <button type="button" class="btn-xs !px-4 !py-2" @click="ask('make_admin')">Jadikan Admin</button>
            </div>
            <button type="button" class="btn-xs btn-xs-danger !px-4 !py-2 ml-auto" :class="! matchingMode && 'sm:ml-0'" @click="ask(matchingMode ? 'delete_matching' : 'delete')">Hapus</button>
        </div>
        @if($filters && $deletableCount > 0 && $users->hasPages())
        <p class="text-sm mt-2 pt-2 border-t border-white/25" x-show="allOnPage || matchingMode">
            <template x-if="! matchingMode"><span>Semua di halaman ini dipilih. <button type="button" class="underline font-semibold text-left" @click="matchingMode = true">Pilih {{ number_format($deletableCount, 0, ',', '.') }} pengguna yang bisa dihapus dari seluruh hasil filter</button></span></template>
            <template x-if="matchingMode"><span>Semua {{ number_format($deletableCount, 0, ',', '.') }} pengguna yang bisa dihapus dari hasil filter dipilih. <button type="button" class="underline font-semibold text-left" @click="matchingMode = false">Kembali ke pilihan sebelumnya</button></span></template>
        </p>
        @endif
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100">
                    <th class="w-12 p-0"><label class="flex items-center justify-center w-12 h-12 cursor-pointer"><input type="checkbox" x-effect="$el.checked = allOnPage; $el.indeterminate = someOnPage" @change="togglePage()" aria-label="Pilih semua di halaman ini" class="w-[18px] h-[18px] rounded"></label></th>
                    <th class="text-left px-2 py-3.5 font-semibold text-gray-600">Pengguna</th>
                    <th class="text-left px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell">Verifikasi</th>
                    <th class="text-left px-4 py-3.5 font-semibold text-gray-600 hidden sm:table-cell">Role</th>
                    <th class="text-center px-4 py-3.5 font-semibold text-gray-600 hidden md:table-cell">Pesanan</th>
                    <th class="text-right px-4 py-3.5 font-semibold text-gray-600 hidden lg:table-cell">Total Belanja</th>
                    <th class="text-left px-4 py-3.5 font-semibold text-gray-600 hidden lg:table-cell">Bergabung</th>
                    <th class="px-4 py-3.5"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($users as $user)
                @php $isSelf = $user->id === auth()->id(); @endphp
                <tr class="transition-colors" @unless($isSelf) :class="has({{ $user->id }}) ? 'bg-[var(--surface)]' : 'hover:bg-gray-50'" @endunless>
                    <td class="p-0">
                        @unless($isSelf)
                        <label class="flex items-center justify-center w-12 h-16 cursor-pointer">
                            <input type="checkbox" :checked="has({{ $user->id }})" @click="pick($event, {{ $user->id }})" aria-label="Pilih {{ $user->name }}" class="w-[18px] h-[18px] rounded">
                        </label>
                        @endunless
                    </td>
                    <td class="px-2 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-[var(--sun)] hidden sm:flex items-center justify-center font-bold text-navy text-sm flex-shrink-0">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</div>
                            <div class="min-w-0 max-w-[190px] sm:max-w-[240px]">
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
                    <td class="px-4 py-3 text-right text-gray-700 whitespace-nowrap hidden lg:table-cell">Rp {{ number_format($user->orders_sum_total ?? 0, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs whitespace-nowrap hidden lg:table-cell">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2 justify-end">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn-xs">Detail</a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn-xs !hidden sm:!inline-flex">Edit</a>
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
        </div>
        @if($users->total() > 0)
        <div class="px-5 py-4 border-t border-gray-100 space-y-4">
            {{ $users->links() }}
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2 text-sm text-gray-500">
                @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <label for="per_page">Baris per halaman</label>
                <select id="per_page" name="per_page" class="select-admin !w-24 !py-1.5" onchange="this.form.submit()">
                    @foreach($perPageOptions as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
                </select>
            </form>
        </div>
        @endif
    </div>

    {{-- Konfirmasi --}}
    <div x-show="modal" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="closeModal()">
        <form method="POST" action="{{ route('admin.users.bulk') }}" x-ref="dialog" role="dialog" aria-modal="true" aria-labelledby="bulk_title" @keydown.tab="trap($event)" @submit="busy = true"
              class="bg-white rounded-[28px] shadow-xl w-full max-w-md max-h-full overflow-y-auto p-6">
            @csrf
            <input type="hidden" name="action" :value="action">
            <input type="hidden" name="ids" :value="matchingMode ? '' : ids.join(',')">
            <input type="hidden" name="confirm_count" value="{{ $deletableCount }}">
            @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <h3 id="bulk_title" class="h-card" :class="danger ? 'text-red-700' : 'text-navy'" x-text="title"></h3>
            <p class="text-sm text-gray-500 mt-2" x-text="note"></p>
            <ul x-show="! matchingMode" class="mt-4 bg-[var(--surface)] rounded-2xl px-4 py-3 text-sm space-y-1">
                <template x-for="name in preview"><li class="truncate" x-text="name"></li></template>
                <li x-show="count > preview.length" class="text-gray-500" x-text="'dan ' + (count - preview.length) + ' lainnya'"></li>
            </ul>
            <div x-show="needTyping" class="mt-4">
                <label class="field-label" for="bulk_typed">Ketik <strong>HAPUS</strong> untuk melanjutkan</label>
                <input id="bulk_typed" x-model="typed" autocomplete="off" class="field" @keydown.enter="if (! ready) $event.preventDefault()">
            </div>
            <div class="flex flex-wrap justify-end gap-3 mt-6">
                <button type="button" x-ref="cancel" class="btn-ghost" @click="closeModal()">Batal</button>
                <button class="disabled:opacity-40 disabled:cursor-not-allowed" :class="danger ? 'btn-danger' : 'btn-primary'" :disabled="! ready || busy" x-text="busy ? 'Memproses...' : (danger ? 'Hapus permanen' : 'Terapkan')"></button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => Alpine.data('userPicker', () => ({
    picked: {}, rows: [], key: '', matching: 0, matchingMode: false, last: null,
    modal: false, action: '', typed: '', busy: false, opener: null,
    init() {
        Object.assign(this, (({ key, rows, matching }) => ({ key, rows, matching }))(this.config = JSON.parse(this.$root.dataset.config)));
        // Pilihan disimpan per filter selama tab terbuka; filter lain mulai dari kosong.
        try {
            Object.keys(sessionStorage).filter(k => k.startsWith('users-select:') && (k !== this.key || this.config.done)).forEach(k => sessionStorage.removeItem(k));
            this.picked = JSON.parse(sessionStorage.getItem(this.key)) || {};
        } catch (e) { this.picked = {} }
    },
    save() { try { sessionStorage.setItem(this.key, JSON.stringify(this.picked)) } catch (e) {} },
    has(id) { return this.matchingMode || id in this.picked },
    get ids() { return Object.keys(this.picked) },
    get count() { return this.matchingMode ? this.matching : this.ids.length },
    get onPage() { return this.rows.filter(r => r.id in this.picked).length },
    get elsewhere() { return this.ids.length - this.onPage },
    get allOnPage() { return this.matchingMode || (this.rows.length > 0 && this.onPage === this.rows.length) },
    get someOnPage() { return ! this.allOnPage && this.onPage > 0 },
    set(row, on) { if (on) this.picked[row.id] = row.name; else delete this.picked[row.id] },
    pick(e, id) {
        this.matchingMode = false;
        const on = e.target.checked, i = this.rows.findIndex(r => r.id === id);
        // Shift+klik memilih rentang.
        const [a, b] = e.shiftKey && this.last !== null ? [Math.min(i, this.last), Math.max(i, this.last)] : [i, i];
        this.rows.slice(a, b + 1).forEach(r => this.set(r, on));
        this.last = i; this.save();
    },
    togglePage() { const on = ! this.allOnPage; this.matchingMode = false; this.rows.forEach(r => this.set(r, on)); this.save() },
    clear() { this.picked = {}; this.matchingMode = false; this.last = null; this.save() },
    get danger() { return this.action.startsWith('delete') },
    get needTyping() { return this.danger && (this.matchingMode || this.count > 20) },
    get ready() { return this.count > 0 && (! this.needTyping || this.typed.trim().toUpperCase() === 'HAPUS') },
    get preview() { return Object.values(this.picked).slice(0, 5) },
    get title() { return ({ delete: 'Hapus', delete_matching: 'Hapus', verify: 'Tandai terverifikasi', make_customer: 'Jadikan Customer', make_admin: 'Jadikan Admin' }[this.action] || '') + ' ' + this.count + ' pengguna?' },
    get note() { return {
        delete: 'Tindakan ini permanen. Admin dan pengguna yang punya pesanan atau ulasan otomatis dilewati.',
        delete_matching: 'Tindakan ini permanen. Admin dan pengguna yang punya pesanan atau ulasan tidak termasuk.',
        verify: 'Email dianggap sah tanpa kode OTP.',
        make_customer: 'Akses panel admin akan dicabut.',
        make_admin: 'Mereka mendapat akses penuh ke panel admin. Yang belum terverifikasi dilewati.',
    }[this.action] || '' },
    ask(action) { this.action = action; this.typed = ''; this.opener = document.activeElement; this.modal = true; this.$nextTick(() => this.$refs.cancel.focus()) },
    closeModal() { if (! this.modal || this.busy) return; this.modal = false; this.opener?.focus() },
    trap(e) {
        const f = [...this.$refs.dialog.querySelectorAll('button,input:not([type=hidden])')].filter(x => x.offsetParent && ! x.disabled), last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); last.focus() }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); f[0].focus() }
    },
})));
</script>
@endsection
