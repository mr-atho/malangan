@props(['accent' => 'text-gold', 'light' => false, 'imgClass' => 'h-9 max-w-[170px]'])
{{-- Logo gambar dari Admin → Pengaturan; bila kosong tampil tulisan. --}}
@php $logo = \App\Models\Setting::logoUrl($light); @endphp
@if($logo)
    <img src="{{ $logo }}" alt="malangan.com" class="{{ $imgClass }} w-auto object-contain object-left">
@else
    <span {{ $attributes->merge(['class' => 'font-display font-extrabold tracking-tight']) }}>malangan<span class="{{ $accent }}">.com</span></span>
@endif
