<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Halaman tidak ditemukan | malangan.com</title>
    @include('layouts.partials.icons')
    @vite(['resources/css/app.css'])
    @include('layouts.partials.theme')
</head>
<body class="min-h-screen flex flex-col items-center justify-center text-center p-6 bg-[var(--surface)]">
    <img src="{{ asset('images/art/topeng.svg') }}" alt="" class="w-40 mb-6">
    <h1 class="h-page text-navy">Halaman tidak ditemukan</h1>
    <p class="mt-3 max-w-md text-gray-500">Alamatnya mungkin berubah atau produknya sudah tidak dijual.</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <a href="{{ url('/produk') }}" class="btn-primary">Lihat Produk</a>
        <a href="{{ url('/') }}" class="btn-ghost">Ke Beranda</a>
    </div>
</body>
</html>
