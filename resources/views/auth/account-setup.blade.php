@extends('layouts.auth')
@section('title', 'Aktifkan Akun')

@section('content')
<div class="p-8">
    <div class="text-center mb-7">
        <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3 icon-bg-navy">
            <svg class="w-6 h-6 text-navy" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <h1 class="h-page font-display text-navy">Aktifkan Akun</h1>
        <p class="text-sm mt-1" style="color:#5F6959;">Halo {{ $user->name }}, buat password untuk akun Anda</p>
    </div>

    <x-auth-messages />

    <form method="POST" action="{{ request()->fullUrl() }}" class="space-y-4">
        @csrf
        <div>
            <label class="field-label" for="email">Email</label>
            <input id="email" type="email" value="{{ $user->email }}" readonly autocomplete="username" class="input-auth">
        </div>
        <div>
            <label class="field-label" for="password">Password</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
                   class="input-auth {{ $errors->has('password') ? 'is-error' : '' }}">
            @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="field-label" for="password_confirmation">Ulangi Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input-auth">
        </div>
        <button type="submit" class="btn-auth !mt-6">Simpan & Masuk</button>
    </form>
</div>
@endsection
