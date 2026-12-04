@php $chatUrl = \App\Models\Setting::whatsappUrl(); @endphp
<div class="fixed right-4 bottom-4 sm:right-6 sm:bottom-6 z-40 flex flex-col items-center gap-3"
     x-data="{ show: false }" x-init="show = scrollY > 500" @scroll.window.passive="show = scrollY > 500">
    <button type="button" x-show="show" x-cloak x-transition.opacity.duration.300ms aria-label="Kembali ke atas"
            @click="scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
            class="w-12 h-12 rounded-full bg-[var(--cta)] text-[var(--ink)] shadow-lg flex items-center justify-center hover:bg-[var(--cta-dk)] transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
    </button>
    @if($chatUrl)
    <a href="{{ $chatUrl }}" target="_blank" rel="noopener" aria-label="Chat admin lewat WhatsApp" title="Chat admin"
       class="w-14 h-14 rounded-full bg-navy text-white shadow-lg flex items-center justify-center hover:brightness-90 transition">
        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.65.08-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.53.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.91-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.69.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.79a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88a9.83 9.83 0 0 1 9.88 9.89c0 5.45-4.44 9.88-9.89 9.88m8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 0 0 5.69 1.45c6.55 0 11.89-5.34 11.89-11.9a11.82 11.82 0 0 0-3.48-8.4Z"/></svg>
    </a>
    @endif
</div>
