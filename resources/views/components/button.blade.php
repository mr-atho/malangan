@props(['href' => null, 'variant' => 'primary', 'type' => 'submit'])
{{-- <x-button>, <x-button href="..." variant="primary|accent|outline"> --}}
@php
    $class = ['primary' => 'btn-primary', 'accent' => 'btn-primary btn-accent', 'outline' => 'btn-ghost bg-white'][$variant] . ' text-center disabled:opacity-50 disabled:cursor-not-allowed';
@endphp
@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
<button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
