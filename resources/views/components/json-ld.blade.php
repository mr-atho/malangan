@props(['data'])
{{-- JSON_HEX_TAG mencegah isi data menutup tag script. --}}
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org'] + $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
