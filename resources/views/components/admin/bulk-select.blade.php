@props([
    'action',              // URL POST aksi massal
    'scope',               // nama unik daftar, mis. "users" / "products"
    'rows',                // [['id' => .., 'name' => ..], ...] baris yang bisa dipilih di halaman ini
    'noun',                // "pengguna" / "produk"
    'actions' => [],       // [value => ['label' => .., 'note' => .., 'danger' => bool, 'input' => 'Label angka']] selain hapus
    'deleteNote' => 'Tindakan ini permanen.',
    'matchingCount' => 0,  // jumlah yang bisa dihapus dari seluruh hasil filter
    'canMatchAll' => false,
    'filters' => [],       // filter aktif, ikut dikirim agar server menghitung ulang
    'deletable' => true,   // false = tanpa tombol Hapus (mis. pesanan)
])
{{--
    Pilih massal yang bertahan antarhalaman (sessionStorage per filter), dengan bilah aksi & konfirmasi.
    Di dalam slot pakai <x-admin.select-all /> di header tabel dan <x-admin.select-row :id :name /> per baris.
--}}
@php
    $config = [
        'key' => $scope . '-select:' . auth()->id() . ':' . json_encode($filters),
        'scope' => $scope, 'rows' => $rows, 'matching' => $matchingCount, 'noun' => $noun,
        'done' => (bool) session('bulk_done'),
        'actions' => ($deletable ? ['delete' => ['label' => 'Hapus', 'note' => $deleteNote, 'danger' => true],
                      'delete_matching' => ['label' => 'Hapus', 'note' => $deleteNote, 'danger' => true]] : []) + $actions,
    ];
    $all = number_format($matchingCount, 0, ',', '.');
@endphp
<div x-data="bulkPicker" data-config="{{ json_encode($config) }}" @keydown.escape.window="closeModal()">
    <div x-show="count" x-cloak x-transition.opacity class="sticky top-0 z-20 mb-4 rounded-3xl bg-navy text-white shadow-lg px-4 sm:px-5 py-3" role="region" aria-label="Aksi massal">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <button type="button" @click="clear()" aria-label="Batalkan pilihan" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center">✕</button>
            <p class="font-semibold text-sm" aria-live="polite">
                <span x-text="count"></span> dipilih<span x-show="! matchingMode && elsewhere" class="font-normal" x-text="' (' + elsewhere + ' di halaman lain)'"></span>
            </p>
            @if($actions)
            <div class="flex gap-2 sm:ml-auto overflow-x-auto no-scrollbar order-last sm:order-none w-full sm:w-auto" x-show="! matchingMode">
                @foreach($actions as $value => $item)
                    <button type="button" class="btn-xs !px-4 !py-2" @click="ask('{{ $value }}')">{{ $item['label'] }}</button>
                @endforeach
            </div>
            @endif
            @if($deletable)
            <button type="button" class="btn-xs btn-xs-danger !px-4 !py-2 ml-auto" @if($actions) :class="! matchingMode && 'sm:ml-0'" @endif @click="ask(matchingMode ? 'delete_matching' : 'delete')">Hapus</button>
            @endif
        </div>
        @if($deletable && $canMatchAll && $matchingCount > 0)
        <p class="text-sm mt-2 pt-2 border-t border-white/25" x-show="allOnPage || matchingMode">
            <template x-if="! matchingMode"><span>Semua di halaman ini dipilih. <button type="button" class="underline font-semibold text-left" @click="matchingMode = true">Pilih {{ $all }} {{ $noun }} yang bisa dihapus dari seluruh hasil filter</button></span></template>
            <template x-if="matchingMode"><span>Semua {{ $all }} {{ $noun }} yang bisa dihapus dari hasil filter dipilih. <button type="button" class="underline font-semibold text-left" @click="matchingMode = false">Kembali ke pilihan sebelumnya</button></span></template>
        </p>
        @endif
    </div>

    {{ $slot }}

    <div x-show="modal" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="closeModal()">
        <form method="POST" action="{{ $action }}" x-ref="dialog" role="dialog" aria-modal="true" aria-labelledby="{{ $scope }}_bulk_title" @keydown.tab="trap($event)" @submit="busy = true"
              class="bg-white rounded-[28px] shadow-xl w-full max-w-md max-h-full overflow-y-auto p-6">
            @csrf
            <input type="hidden" name="action" :value="action">
            <input type="hidden" name="ids" :value="matchingMode ? '' : ids.join(',')">
            <input type="hidden" name="confirm_count" value="{{ $matchingCount }}">
            @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <h3 id="{{ $scope }}_bulk_title" class="h-card" :class="danger ? 'text-red-700' : 'text-navy'" x-text="title"></h3>
            <p class="text-sm text-gray-500 mt-2" x-text="note"></p>
            <ul x-show="! matchingMode" class="mt-4 bg-[var(--surface)] rounded-2xl px-4 py-3 text-sm space-y-1">
                <template x-for="name in preview"><li class="truncate" x-text="name"></li></template>
                <li x-show="count > preview.length" class="text-gray-500" x-text="'dan ' + (count - preview.length) + ' lainnya'"></li>
            </ul>
            <div x-show="inputLabel" class="mt-4">
                <label class="field-label" for="{{ $scope }}_bulk_amount" x-text="inputLabel"></label>
                <input id="{{ $scope }}_bulk_amount" type="number" name="amount" min="0" max="100000" step="1" inputmode="numeric" x-model="amount" :disabled="! inputLabel" class="field !w-40">
            </div>
            <div x-show="needTyping" class="mt-4">
                <label class="field-label" for="{{ $scope }}_bulk_typed">Ketik <strong>HAPUS</strong> untuk melanjutkan</label>
                <input id="{{ $scope }}_bulk_typed" x-model="typed" autocomplete="off" class="field" @keydown.enter="if (! ready) $event.preventDefault()">
            </div>
            <div class="flex flex-wrap justify-end gap-3 mt-6">
                <button type="button" x-ref="cancel" class="btn-ghost" @click="closeModal()">Batal</button>
                <button class="disabled:opacity-40 disabled:cursor-not-allowed" :class="danger ? 'btn-danger' : 'btn-primary'" :disabled="! ready || busy" x-text="busy ? 'Memproses...' : (danger ? 'Hapus permanen' : 'Terapkan')"></button>
            </div>
        </form>
    </div>
</div>

@once
<script>
document.addEventListener('alpine:init', () => Alpine.data('bulkPicker', () => ({
    picked: {}, rows: [], key: '', matching: 0, matchingMode: false, last: null, actions: {}, noun: '',
    modal: false, action: '', typed: '', amount: '', busy: false, opener: null,
    init() {
        const c = JSON.parse(this.$root.dataset.config);
        Object.assign(this, { key: c.key, rows: c.rows, matching: c.matching, actions: c.actions, noun: c.noun });
        // Pilihan disimpan per filter selama tab terbuka; filter lain mulai dari kosong.
        try {
            Object.keys(sessionStorage).filter(k => k.startsWith(c.scope + '-select:') && (k !== this.key || c.done)).forEach(k => sessionStorage.removeItem(k));
            this.picked = JSON.parse(sessionStorage.getItem(this.key)) || {};
        } catch (e) { this.picked = {} }
        window.addEventListener('pageshow', () => { this.busy = false; this.modal = false });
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
    get danger() { return !! this.actions[this.action]?.danger },
    get needTyping() { return this.danger && (this.matchingMode || this.count > 20) },
    get inputLabel() { return this.actions[this.action]?.input || '' },
    get amountOk() { return ! this.inputLabel || /^\d{1,6}$/.test(String(this.amount)) },
    get ready() { return this.count > 0 && this.amountOk && (! this.needTyping || this.typed.trim().toUpperCase() === 'HAPUS') },
    get preview() { return Object.values(this.picked).slice(0, 5) },
    get title() { return (this.actions[this.action]?.label || '') + ' ' + this.count + ' ' + this.noun + '?' },
    get note() { return this.actions[this.action]?.note || '' },
    ask(action) { this.action = action; this.typed = ''; this.amount = ''; this.opener = document.activeElement; this.modal = true; this.$nextTick(() => this.$refs.cancel.focus()) },
    closeModal() { if (! this.modal || this.busy) return; this.modal = false; this.opener?.focus() },
    trap(e) {
        const f = [...this.$refs.dialog.querySelectorAll('button,input:not([type=hidden])')].filter(x => x.offsetParent && ! x.disabled), last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); last.focus() }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); f[0].focus() }
    },
})));
</script>
@endonce
