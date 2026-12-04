@props(['column', 'label', 'sort' => null, 'dir' => 'desc', 'align' => 'left', 'firstDir' => 'asc'])
{{-- Judul kolom yang bisa diklik untuk mengurutkan; klik lagi membalik arah. Filter & jumlah baris tetap terbawa. --}}
@php
    $active = $sort === $column;
    $next = $active ? ($dir === 'asc' ? 'desc' : 'asc') : $firstDir;
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]);
    $justify = ['left' => 'justify-start', 'center' => 'justify-center', 'right' => 'justify-end'][$align];
@endphp
<th {{ $attributes->merge(['class' => "text-$align"]) }} @if($active) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" class="inline-flex items-center gap-1 {{ $justify }} hover:text-navy {{ $active ? 'text-navy' : '' }}"
       title="Urutkan {{ strtolower($label) }} {{ $next === 'asc' ? 'naik' : 'turun' }}">
        {{ $label }}
        <svg class="w-3.5 h-3.5 {{ $active ? '' : 'opacity-30' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            @if($active && $dir === 'asc')<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/>
            @elseif($active)<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
            @else<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 9l4-4 4 4M16 15l-4 4-4-4"/>@endif
        </svg>
    </a>
</th>
