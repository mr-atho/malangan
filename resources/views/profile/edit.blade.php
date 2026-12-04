@extends('layouts.app')
@section('title', 'Profil Saya')
@section('robots', 'noindex,nofollow')

@section('content')
<x-account-layout title="Profil Saya">
    <div class="space-y-6">

        {{-- Informasi Profil --}}
        <x-card>
            <h2 class="h-card font-display text-navy mb-1">Informasi Profil</h2>
            <p class="text-sm text-gray-500 mb-6">Perbarui nama, email, dan nomor HP akun Anda.</p>

            <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')

                <div>
                    <label class="field-label">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="field @error('name') border-red-300 @enderror">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="field @error('email') border-red-300 @enderror">
                    @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror

                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <div class="mt-2 p-3 bg-amber-50 rounded-lg border border-amber-200">
                            <p class="text-sm text-amber-700">
                                Email belum diverifikasi.
                                <form method="post" action="{{ route('verification.otp.resend') }}" class="inline">
                                    @csrf
                                    <button type="submit" class="underline font-medium hover:text-amber-900">Kirim ulang OTP.</button>
                                </form>
                            </p>
                        </div>
                    @endif
                </div>

                <div>
                    <label class="field-label">Nomor HP <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                           class="field"
                           placeholder="08xx-xxxx-xxxx">
                </div>

                <div>
                    <label class="field-label">Alamat <span class="text-gray-400 font-normal">(opsional)</span></label>
                    <textarea name="address" rows="3" placeholder="Alamat lengkap..."
                              class="field resize-none">{{ old('address', $user->address) }}</textarea>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <button type="submit" class="btn-primary">Simpan Perubahan</button>
                    @if (session('status') === 'profile-updated')
                        <p x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)"
                           class="text-sm text-emerald-600 font-medium">Profil berhasil disimpan.</p>
                    @endif
                </div>
            </form>
        </x-card>

        {{-- Ganti Password --}}
        <x-card>
            <h2 class="h-card font-display text-navy mb-1">Ganti Password</h2>
            <p class="text-sm text-gray-500 mb-6">Gunakan password yang kuat dan unik untuk keamanan akun.</p>

            <form method="post" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('put')

                <div>
                    <label class="field-label">Password Saat Ini</label>
                    <input type="password" name="current_password" autocomplete="current-password"
                           class="field @error('current_password', 'updatePassword') border-red-300 @enderror">
                    @error('current_password', 'updatePassword')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label">Password Baru</label>
                    <input type="password" name="password" autocomplete="new-password"
                           class="field @error('password', 'updatePassword') border-red-300 @enderror">
                    @error('password', 'updatePassword')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="field-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password"
                           class="field">
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <button type="submit" class="btn-primary">Ganti Password</button>
                    @if (session('status') === 'password-updated')
                        <p x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)"
                           class="text-sm text-emerald-600 font-medium">Password berhasil diganti.</p>
                    @endif
                </div>
            </form>
        </x-card>

        {{-- Hapus Akun --}}
        <div class="bg-white rounded-3xl shadow-sm border border-red-100 p-6" x-data="{ confirmDelete: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
            <h2 class="h-card font-display text-red-600 mb-1">Hapus Akun</h2>
            <p class="text-sm text-gray-500 mb-5">Setelah akun dihapus, semua data Anda akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.</p>

            <button @click="confirmDelete = true" type="button"
                    class="btn-danger">
                Hapus Akun Saya
            </button>

            {{-- Confirmation Modal --}}
            <div x-show="confirmDelete" x-cloak
                 class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div class="bg-white rounded-3xl shadow-xl max-w-md w-full p-6" @click.stop>
                    <h3 class="h-card font-display mb-2">Hapus akun ini?</h3>
                    <p class="text-sm text-gray-600 mb-5">Masukkan password Anda untuk mengkonfirmasi penghapusan akun secara permanen. Semua pesanan dan data Anda akan hilang.</p>

                    <form method="post" action="{{ route('profile.destroy') }}">
                        @csrf
                        @method('delete')

                        <div class="mb-4">
                            <label class="field-label">Password</label>
                            <input type="password" name="password" placeholder="Masukkan password..."
                                   class="field @error('password', 'userDeletion') border-red-300 @enderror">
                            @error('password', 'userDeletion')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="flex gap-3 justify-end">
                            <button type="button" @click="confirmDelete = false"
                                    class="btn-ghost">
                                Batal
                            </button>
                            <button type="submit"
                                    class="btn-danger">
                                Ya, Hapus Akun
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

    </div>
</x-account-layout>
@endsection
