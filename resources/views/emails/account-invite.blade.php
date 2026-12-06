@extends('emails.layout')
@section('subject', 'Akun malangan.com Anda sudah dibuat')

@section('content')
<h2 style="margin:0 0 8px;font-size:22px;color:#245270;font-weight:700;">Akun Anda sudah dibuat</h2>
<p style="margin:0 0 24px;font-size:15px;color:#5F6959;">Halo, <strong>{{ $name }}</strong>!</p>

<p style="margin:0 0 20px;font-size:15px;color:#3A4236;line-height:1.6;">
  Tim <strong>malangan.com</strong> membuatkan akun untuk Anda saat mencatat pesanan Anda.
  Buat password Anda sendiri untuk mulai memakai akun ini: melihat status pesanan, riwayat belanja, dan memesan lagi dengan mudah.
</p>

<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
  <tr>
    <td align="center">
      <a href="{{ $url }}" style="display:inline-block;background:#245270;color:#ffffff;font-weight:700;font-size:15px;padding:14px 36px;border-radius:50px;text-decoration:none;">
        Buat Password →
      </a>
    </td>
  </tr>
</table>

<p style="margin:0 0 8px;font-size:13px;color:#6F7968;text-align:center;">
  Tautan ini berlaku {{ $days }} hari dan hanya bisa dipakai sekali. Setelah itu, gunakan "Lupa password" di halaman masuk.
</p>
<p style="margin:0;font-size:13px;color:#6F7968;text-align:center;">
  Tidak merasa berbelanja di malangan.com? Abaikan email ini atau hubungi <a href="mailto:info@malangan.com" style="color:#245270;">info@malangan.com</a>.
</p>
@endsection
