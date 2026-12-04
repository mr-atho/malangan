@extends('admin.layout')
@section('title', 'Pengaturan')

@section('admin-content')
<form action="{{ route('admin.settings.update') }}" method="POST" class="max-w-2xl space-y-5">
    @csrf @method('PUT')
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
