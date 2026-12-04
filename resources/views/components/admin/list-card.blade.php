{{--
    Kartu daftar admin: bilah alat (cari & filter) di atas, tabel di tengah, pagination di bawah.
    Pemakaian: <x-admin.list-card> <x-slot:toolbar>…</x-slot:toolbar> <table>…</table> <x-slot:footer>…</x-slot:footer> </x-admin.list-card>
--}}
<section {{ $attributes->merge(['class' => 'bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden']) }}>
    @isset($toolbar)
        <div class="p-4 sm:px-5 border-b border-gray-100 space-y-3">{{ $toolbar }}</div>
    @endisset
    <div class="overflow-x-auto">{{ $slot }}</div>
    @if(isset($footer) && trim($footer) !== '')
        <div class="px-5 py-4 border-t border-gray-100 space-y-4">{{ $footer }}</div>
    @endif
</section>
