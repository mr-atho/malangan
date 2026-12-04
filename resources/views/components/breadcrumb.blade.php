@props(['items' => []])
<div class="bg-cream">
    <nav aria-label="Jejak halaman" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-center gap-2 text-sm text-gray-500">
        @foreach($items as $item)
            @if(!$loop->last)
                <a href="{{ $item['url'] }}" class="hover:text-navy">{{ $item['label'] }}</a>
                <span aria-hidden="true">/</span>
            @else
                <span class="text-navy font-medium truncate max-w-xs">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
</div>
<x-json-ld :data="['@type' => 'BreadcrumbList', 'itemListElement' => collect($items)->values()->map(fn ($item, $i) => array_filter([
    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['label'], 'item' => $item['url'] ?? null,
]))->all()]" />
