{{-- Pasang di form: x-data="unsavedGuard" @input="dirty = true" @change="dirty = true" @submit="dirty = false".
     Browser mengingatkan bila halaman ditinggal padahal ada isian yang belum disimpan. --}}
@once
<script>
document.addEventListener('alpine:init', () => Alpine.data('unsavedGuard', () => ({
    dirty: false,
    init() {
        window.addEventListener('beforeunload', (e) => { if (this.dirty) { e.preventDefault(); e.returnValue = '' } });
    },
})));
</script>
@endonce
