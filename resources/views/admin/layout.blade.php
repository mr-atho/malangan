<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    @include('layouts.partials.icons')
    <title>@yield('title', 'Admin') | malangan.com</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.theme')
    <style>
        .sidebar-link { display: flex; align-items: center; gap: .75rem; min-height: 2.75rem; padding: .5rem .75rem; border-radius: .875rem; font-size: .9375rem; font-weight: 500; color: #fff; transition: background-color .15s; }
        .sidebar-link:focus-visible, aside button:focus-visible, aside a:focus-visible { outline: 2px solid var(--cta); outline-offset: 2px; }
        .sidebar-link:hover, .sidebar-link.active { background-color: rgba(255,255,255,0.16); color: white; }
        .sidebar-link.active { background-color: #fff; color: var(--leaf); font-weight: 700; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[var(--surface)] antialiased">
<div class="flex h-screen overflow-hidden" x-data="{ open: false }" @keydown.escape.window="open = false">

    {{-- Mobile overlay --}}
    <div x-show="open" x-cloak @click="open = false"
         class="fixed inset-0 bg-black/50 z-20 lg:hidden"
         x-transition:enter="transition-opacity duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"></div>

    {{-- Sidebar --}}
    <x-admin.sidebar />

    {{-- Main --}}
    <div class="flex-1 flex flex-col overflow-hidden min-w-0">
        <header class="bg-white border-b border-gray-200 px-4 sm:px-6 h-16 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" @click="open = !open" aria-label="Buka menu" aria-controls="admin_sidebar" :aria-expanded="open" class="lg:hidden p-2 -ml-2 rounded-lg text-gray-500 hover:text-navy hover:bg-gray-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="h-bar font-display text-navy">@yield('title', 'Dashboard')</h1>
            </div>
            <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-navy transition-colors flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span class="hidden sm:inline">Lihat Toko</span>
            </a>
        </header>

        @if(session('success'))
            <div class="mx-6 mt-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl px-4 py-3 text-sm flex items-center gap-2">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">{{ session('error') }}</div>
        @endif

        <main class="flex-1 overflow-y-auto p-6">
            @yield('admin-content')
        </main>

        <footer class="flex-shrink-0 bg-white border-t border-gray-200 px-4 sm:px-6 py-3 text-gray-500"><x-site-credit /></footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
