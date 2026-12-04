@props(['subtitle' => null])
<div {{ $attributes->merge(['class' => 'mb-8']) }}>
    <h1 class="h-page font-display text-navy">{{ $slot }}</h1>
    @if($subtitle)<p class="mt-2 text-zinc-500">{{ $subtitle }}</p>@endif
</div>
