@props(['accent' => 'text-gold'])
@if(file_exists(public_path('images/logo.png')))
    <img src="{{ asset('images/logo.png') }}" alt="malangan.com" {{ $attributes->merge(['class' => 'h-8 w-auto']) }}>
@else
    <span {{ $attributes->merge(['class' => 'font-display font-extrabold tracking-tight']) }}>malangan<span class="{{ $accent }}">.com</span></span>
@endif
