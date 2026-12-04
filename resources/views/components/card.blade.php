@props(['flush' => false])
<div {{ $attributes->merge(['class' => 'bg-white rounded-[28px] border-[1.5px] border-[var(--sun)]' . ($flush ? '' : ' p-6')]) }}>
    {{ $slot }}
</div>
