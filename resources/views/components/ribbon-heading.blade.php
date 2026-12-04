<div {{ $attributes->merge(['class' => 'w-72 sm:w-96 mx-auto bg-[var(--panel)]']) }}>
    <h2 class="h-section ribbon w-4/5 bg-[var(--surface)] text-navy font-display text-center py-3">{{ $slot }}</h2>
</div>
