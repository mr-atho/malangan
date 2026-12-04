@props(['text' => 'Malangan'])
<div {{ $attributes->merge(['class' => 'bg-navy text-white py-3 sm:py-4 overflow-hidden']) }} aria-hidden="true">
    <div class="marquee font-display font-extrabold text-2xl sm:text-4xl uppercase">
        @for($i = 0; $i < 16; $i++)<span>{{ $text }}</span>@endfor
    </div>
</div>
