{{-- Baris hak cipta & versi; dipakai di toko, akun, login, dan admin. --}}
<div {{ $attributes->merge(['class' => 'text-xs flex flex-wrap items-center justify-between gap-x-6 gap-y-2']) }}>
    <p>© 2011 - {{ date('Y') }} malangan.com &middot; Dibuat dengan cinta di Malang oleh <a href="https://advogy.id/" target="_blank" rel="noopener" class="font-semibold text-navy hover:underline">Advogy</a></p>
    <x-app-version class="ml-auto" />
</div>
