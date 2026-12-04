@props(['emoji' => '📭', 'title', 'description' => '', 'actionLabel' => null, 'actionHref' => null])
<div class="text-center py-20 bg-[var(--surface)] rounded-[36px] px-5">
    <div class="text-7xl mb-4">{{ $emoji }}</div>
    <h3 class="h-card font-display mb-2">{{ $title }}</h3>
    @if($description)
        <p class="text-gray-500 text-sm mb-6">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionHref)
        <x-button :href="$actionHref">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
