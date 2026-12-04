@props(['icon', 'label', 'href' => null, 'action' => null, 'method' => 'POST', 'danger' => false, 'confirm' => null, 'confirmTitle' => null, 'confirmButton' => null, 'newTab' => false, 'disabled' => null])
{{-- Tombol aksi ikon dengan tooltip; label tetap terbaca pembaca layar. --}}
@php
    $paths = [
        'view' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.5 12C3.8 7.9 7.6 5 12 5s8.2 2.9 9.5 7c-1.3 4.1-5.1 7-9.5 7s-8.2-2.9-9.5-7z',
        'edit' => 'M15.2 5.2l3.6 3.6M4 20h4L19.4 8.6a2.5 2.5 0 00-3.6-3.6L4 16.4V20z',
        'copy' => 'M8 8V5a2 2 0 012-2h9a2 2 0 012 2v9a2 2 0 01-2 2h-3M5 8h9a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2v-9a2 2 0 012-2z',
        'delete' => 'M4 7h16M10 11v6m4-6v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3',
        'external' => 'M14 4h6v6m0-6L10 14M18 13v5a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2h5',
        'check' => 'M5 13l4 4L19 7',
    ];
    $class = 'icon-action' . ($danger ? ' icon-action-danger' : '');
@endphp
@if($disabled)
    <span class="{{ $class }} opacity-40 cursor-not-allowed" tabindex="0" role="img" data-tip="{{ $disabled }}" aria-label="{{ $label }} tidak tersedia: {{ $disabled }}">
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="{{ $paths[$icon] }}"/></svg>
    </span>
@elseif($href)
    <a href="{{ $href }}" class="{{ $class }}" data-tip="{{ $label }}" aria-label="{{ $label }}" @if($newTab) target="_blank" rel="noopener" @endif {{ $attributes }}>
        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="{{ $paths[$icon] }}"/></svg>
    </a>
@else
    <form action="{{ $action }}" method="POST" class="inline-flex" @if($confirm) data-confirm="{{ $confirm }}" data-confirm-tone="{{ $danger ? 'danger' : 'primary' }}" @if($confirmTitle) data-confirm-title="{{ $confirmTitle }}" @endif @if($confirmButton) data-confirm-button="{{ $confirmButton }}" @endif @endif>
        @csrf
        @unless(strtoupper($method) === 'POST') @method($method) @endunless
        <button class="{{ $class }}" data-tip="{{ $label }}" aria-label="{{ $label }}" {{ $attributes }}>
            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="{{ $paths[$icon] }}"/></svg>
        </button>
    </form>
@endif
