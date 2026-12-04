@extends('admin.layout')
@section('title', 'Pengaturan')

@section('admin-content')
<form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="max-w-2xl space-y-5">
    @csrf @method('PUT')
    <x-card>
        <h2 class="h-card text-navy mb-1">Logo</h2>
        <p class="text-sm text-gray-500 mb-5">Menggantikan tulisan "malangan.com" di navbar, footer, halaman login, dan panel admin. Paling bagus logo melebar dengan latar transparan.</p>
        @foreach([
            ['logo', 'Logo utama', $logo, 'Untuk latar terang.', 'bg-white'],
            ['logo_light', 'Logo untuk latar gelap (opsional)', $logoLight, 'Dipakai di sidebar admin. Bila kosong, logo utama diberi kotak putih.', 'bg-navy'],
        ] as [$key, $label, $path, $help, $bg])
        <div class="{{ $loop->first ? '' : 'mt-6 pt-6 border-t border-gray-100' }}">
            <p class="field-label">{{ $label }}</p>
            @if($path)
            <div class="flex flex-wrap items-center gap-4 mb-3">
                <span class="{{ $bg }} rounded-2xl border border-gray-200 px-4 py-3"><img src="{{ asset('storage/' . $path) }}" alt="{{ $label }} saat ini" class="h-10 max-w-[220px] w-auto object-contain"></span>
                <label class="flex items-center gap-2 text-sm text-red-700 cursor-pointer">
                    <input type="checkbox" name="remove_{{ $key }}" value="1" class="w-4 h-4"> Hapus, kembali ke {{ $key === 'logo' ? 'tulisan' : 'logo utama' }}
                </label>
            </div>
            @endif
            <x-admin.dropzone :name="$key" accept="image/png,image/webp,image/jpeg,image/svg+xml" :max-kb="1024" :hint="$help . ' PNG, WEBP, JPG, atau SVG, maks 1 MB.'" />
        </div>
        @endforeach
    </x-card>
    <x-card>
        <h2 class="h-card text-navy mb-1">Tombol Chat Admin</h2>
        <p class="text-sm text-gray-500 mb-5">Tombol WhatsApp di kanan bawah toko. Kosongkan nomor untuk menyembunyikannya.</p>
        <div class="space-y-4">
            <div>
                <label class="field-label" for="whatsapp_number">Nomor WhatsApp</label>
                <input id="whatsapp_number" name="whatsapp_number" type="tel" class="field @error('whatsapp_number') border-red-300 @enderror" placeholder="0812-3456-7890" value="{{ old('whatsapp_number', $number) }}">
                @error('whatsapp_number')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                <p class="text-xs text-gray-500 mt-1">Awalan 0 otomatis diubah menjadi 62.</p>
            </div>
            <div>
                <label class="field-label" for="whatsapp_message">Pesan awal (opsional)</label>
                <textarea id="whatsapp_message" name="whatsapp_message" rows="3" maxlength="300" class="field" placeholder="Halo Admin, saya ingin bertanya...">{{ old('whatsapp_message', $greeting) }}</textarea>
                @error('whatsapp_message')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-card>
    <x-card>
        <h2 class="h-card text-navy mb-1">Google Search Console</h2>
        <p class="text-sm text-gray-500 mb-4">Tempel isi <code>content</code> dari metode verifikasi "Tag HTML".</p>
        <label class="field-label" for="google_verification">Kode verifikasi</label>
        <input id="google_verification" name="google_verification" maxlength="100" class="field" value="{{ old('google_verification', $googleVerification) }}">
        @error('google_verification')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
    </x-card>
    <x-button>Simpan Pengaturan</x-button>
</form>
@endsection
