@props([
    'action',
    'placeholder' => 'Cari...',
    'value' => null,
    'resetUrl' => null,   // tujuan tombol ✕
    'size' => 'md',
    'append' => null,     // slot elemen tambahan setelah kolom (mis. select)
])
{{-- Form pencarian standar: slot utama untuk input hidden yang ingin dipertahankan. --}}
<form action="{{ $action }}" method="GET" role="search" {{ $attributes->merge(['class' => 'flex flex-wrap gap-3']) }}>
    {{ $slot }}
    <x-search-field :placeholder="$placeholder" :value="$value" :clear-url="$resetUrl" :size="$size" />
    @if($append){{ $append }}@endif
</form>
