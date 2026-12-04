{{--
    Popup konfirmasi untuk semua form bertanda data-confirm="Pesan".
    Opsional: data-confirm-title, data-confirm-button, data-confirm-tone="danger|primary".
--}}
<div x-data="confirmDialog" x-show="open" x-cloak x-transition.opacity
     @confirm-open.window="show($event.detail)" @confirm-reset.window="open = false; busy = false" @keydown.escape.window="cancel()"
     class="fixed inset-0 z-[120] bg-black/50 flex items-center justify-center p-4" @click.self="cancel()">
    <div x-ref="box" role="alertdialog" aria-modal="true" aria-labelledby="confirm_title" aria-describedby="confirm_message" @keydown.tab="trap($event)"
         class="bg-white rounded-[28px] shadow-xl w-full max-w-md p-6" x-show="open" x-transition.scale.95>
        <div class="flex items-start gap-4">
            <span class="w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0" :class="danger ? 'bg-red-50 text-red-600' : 'bg-[var(--surface)] text-navy'" aria-hidden="true">
                <svg x-show="danger" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                <svg x-show="! danger" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.2 9a4 4 0 017.6 1c0 2.5-3.8 3-3.8 5m0 3h.01M12 21a9 9 0 100-18 9 9 0 000 18z"/></svg>
            </span>
            <div class="min-w-0">
                <h3 id="confirm_title" class="h-card" :class="danger ? 'text-red-700' : 'text-navy'" x-text="title"></h3>
                <p id="confirm_message" class="text-sm text-gray-600 mt-1.5 break-words" x-text="message"></p>
            </div>
        </div>
        <div class="flex flex-wrap justify-end gap-3 mt-6">
            <button type="button" x-ref="cancel" class="btn-ghost" @click="cancel()">Batal</button>
            <button type="button" x-ref="ok" :class="danger ? 'btn-danger' : 'btn-primary'" :disabled="busy" @click="accept()" x-text="busy ? 'Memproses...' : button"></button>
        </div>
    </div>
</div>

@once
<script>
// Cegat kiriman form bertanda data-confirm sebelum terkirim, lalu tampilkan popup.
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (! form.dataset.confirm || form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    window.dispatchEvent(new CustomEvent('confirm-open', { detail: { form, submitter: e.submitter } }));
}, true);

document.addEventListener('alpine:init', () => Alpine.data('confirmDialog', () => ({
    open: false, busy: false, form: null, submitter: null, opener: null,
    title: '', message: '', button: '', danger: true,
    show({ form, submitter }) {
        const d = form.dataset;
        this.form = form; this.submitter = submitter; this.opener = document.activeElement; this.busy = false;
        this.danger = (d.confirmTone || 'danger') === 'danger';
        this.message = d.confirm;
        this.title = d.confirmTitle || (this.danger ? 'Yakin ingin menghapus?' : 'Konfirmasi');
        this.button = d.confirmButton || (this.danger ? 'Ya, hapus' : 'Ya, lanjutkan');
        this.open = true;
        this.$nextTick(() => this.$refs.cancel.focus());
    },
    cancel() { if (! this.open || this.busy) return; this.open = false; this.opener?.focus() },
    accept() {
        this.busy = true;
        this.form.dataset.confirmed = '1';
        this.form.requestSubmit(this.submitter && this.form.contains(this.submitter) ? this.submitter : undefined);
    },
    trap(e) {
        const [a, b] = [this.$refs.cancel, this.$refs.ok];
        if (e.shiftKey && document.activeElement === a) { e.preventDefault(); b.focus() }
        else if (! e.shiftKey && document.activeElement === b) { e.preventDefault(); a.focus() }
    },
})));
// Kembali lewat tombol Back (bfcache): izinkan konfirmasi lagi.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-confirmed]').forEach(f => delete f.dataset.confirmed);
    window.dispatchEvent(new CustomEvent('confirm-reset'));
});
</script>
@endonce
