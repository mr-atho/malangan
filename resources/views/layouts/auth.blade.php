<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    @include('layouts.partials.icons')
    <title>@yield('title', 'Autentikasi') – malangan.com</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.theme')
    <style>
        .icon-bg-navy { background-color: rgba(59,112,146,0.1); }
        .input-otp {
            display: block;
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            font-size: 1.5rem;
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.5em;
            color: var(--leaf);
            background-color: #f9fafb;
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
        }
        .input-otp:focus { border-color: var(--navy); box-shadow: 0 0 0 3px rgba(59,112,146,0.15); background-color: #fff; }
        [x-cloak] { display:none !important; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center p-4" style="background-color:var(--surface);">

<div class="w-full max-w-md my-auto py-6">

    {{-- Logo --}}
    <div class="text-center mb-7">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 group">
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="malangan.com" class="h-10 w-auto">
            @else
                <div class="w-10 h-10 bg-navy rounded-full flex items-center justify-center font-display font-bold text-white text-sm">M</div>
                <span class="font-display text-2xl font-bold text-navy">malangan<span class="text-gold">.com</span></span>
            @endif
        </a>
    </div>

    <div class="bg-white rounded-[36px] shadow-sm">
        @yield('content')
    </div>

    @hasSection('footer_link')
    <p class="text-center text-sm text-gray-500 mt-5">@yield('footer_link')</p>
    @endif

</div>

<footer class="w-full max-w-7xl pt-4 sm:px-4 text-gray-500"><x-site-credit /></footer>

@stack('scripts')
</body>
</html>
