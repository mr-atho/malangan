@if ($paginator->hasPages())
@php
    $item = 'min-w-[2.75rem] h-11 px-3 inline-flex items-center justify-center rounded-full text-sm font-bold transition-colors';
    $link = $item . ' bg-[var(--surface)] text-navy hover:bg-[var(--sun)]';
    $off = $item . ' text-gray-300 cursor-not-allowed';
    $chev = fn ($d) => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="' . $d . '"/></svg>';
@endphp
<nav role="navigation" aria-label="Navigasi halaman" class="w-full flex flex-col sm:flex-row items-center justify-between gap-4">
    <p class="text-sm text-gray-500">Menampilkan <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong></p>
    <div class="flex flex-wrap items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="{{ $off }}" aria-disabled="true">{!! $chev('M15 19l-7-7 7-7') !!}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $link }}">{!! $chev('M15 19l-7-7 7-7') !!}</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $item }} text-gray-500 !min-w-0 !px-1">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="{{ $item }} bg-navy text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="{{ $link }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $link }}">{!! $chev('M9 5l7 7-7 7') !!}</a>
        @else
            <span class="{{ $off }}" aria-disabled="true">{!! $chev('M9 5l7 7-7 7') !!}</span>
        @endif
    </div>
</nav>
@endif
