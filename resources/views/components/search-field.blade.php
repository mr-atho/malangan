@props([
    'name' => 'search',
    'value' => null,
    'placeholder' => 'Cari...',
    'label' => null,        // label untuk pembaca layar (default: placeholder)
    'clearUrl' => null,     // tautan saat ✕ ditekan; kosong = kosongkan kolom & kirim ulang form
    'size' => 'md',         // md | sm
    'autofocus' => false,
])
{{-- Kolom pencarian standar. Bisa dipakai di dalam form mana pun; lihat juga <x-search-bar>. --}}
@php
    $current = $value ?? request($name, '');
    $current = is_string($current) ? $current : '';
    $id = 'search_' . Str::random(6);
    $height = $size === 'sm' ? 'h-11' : 'h-12';
    $button = $size === 'sm' ? 'w-8 h-8' : 'w-9 h-9';
@endphp
<div {{ $attributes->merge(['class' => 'relative flex-1 min-w-[180px]']) }}
     x-data="{ q: @js($current), initial: @js($current) }">
    <label for="{{ $id }}" class="sr-only">{{ $label ?? $placeholder }}</label>
    <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    <input id="{{ $id }}" type="search" name="{{ $name }}" value="{{ $current }}" x-model="q" placeholder="{{ $placeholder }}"
           autocomplete="off" enterkeyhint="search" maxlength="100" @if($autofocus) autofocus @endif
           @keydown.escape="if (q) { q = ''; $event.stopPropagation() }"
           class="search-input {{ $height }} w-full rounded-full border-[1.5px] border-[var(--sun)] bg-white pl-11 pr-[5.5rem] text-[.9375rem] text-[var(--ink)] placeholder:text-gray-500">
    @if($clearUrl)
        <a href="{{ $clearUrl }}" x-show="q" @if($current === '') x-cloak @endif aria-label="Hapus pencarian" class="absolute right-12 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full text-gray-500 hover:bg-[var(--surface)] hover:text-navy flex items-center justify-center">✕</a>
    @else
        <button type="button" x-show="q" @if($current === '') x-cloak @endif aria-label="Hapus pencarian"
                @click="q = ''; initial ? $nextTick(() => $el.form.requestSubmit()) : $el.previousElementSibling?.focus?.()"
                class="absolute right-12 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full text-gray-500 hover:bg-[var(--surface)] hover:text-navy flex items-center justify-center">✕</button>
    @endif
    <button type="submit" aria-label="Cari" class="absolute right-1.5 top-1/2 -translate-y-1/2 {{ $button }} rounded-full bg-[var(--cta)] text-[var(--ink)] hover:bg-[var(--cta-dk)] flex items-center justify-center">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </button>
</div>
