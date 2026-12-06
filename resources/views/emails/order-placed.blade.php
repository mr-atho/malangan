@extends('emails.layout')
@section('subject', 'Pesanan #' . $order->order_number . ' Berhasil Dibuat')

@section('content')
<h2 style="margin:0 0 8px;font-size:22px;color:#245270;font-weight:700;">Pesanan Berhasil Dibuat!</h2>
<p style="margin:0 0 24px;font-size:15px;color:#5F6959;">Halo, <strong>{{ $name }}</strong>!</p>

<p style="margin:0 0 20px;font-size:15px;color:#3A4236;line-height:1.6;">
  Pesanan Anda telah kami terima dan sedang menunggu konfirmasi dari tim malangan.com.
  Kami akan memproses pesanan Anda dalam 1×24 jam.
</p>

{{-- Order Info --}}
<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #DDE1D4;border-radius:12px;overflow:hidden;">
  <tr style="background:#245270;">
    <td style="padding:12px 20px;font-size:13px;font-weight:600;color:#D6E9F0;">No. Pesanan</td>
    <td style="padding:12px 20px;font-size:13px;font-weight:700;color:#ffffff;text-align:right;">#{{ $order->order_number }}</td>
  </tr>
  <tr style="background:#F5F7F1;">
    <td style="padding:10px 20px;font-size:13px;color:#5F6959;">Tanggal</td>
    <td style="padding:10px 20px;font-size:13px;color:#3A4236;text-align:right;">{{ $order->created_at->format('d F Y, H:i') }} WIB</td>
  </tr>
  <tr>
    <td style="padding:10px 20px;font-size:13px;color:#5F6959;">Metode Bayar</td>
    <td style="padding:10px 20px;font-size:13px;color:#3A4236;text-align:right;">{{ $order->payment_method_label }}</td>
  </tr>
</table>

{{-- Items --}}
<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
  <tr style="background:#F5F7F1;">
    <td style="padding:10px 20px;font-size:12px;font-weight:600;color:#6F7968;text-transform:uppercase;border-radius:8px 0 0 0;">Produk</td>
    <td style="padding:10px 20px;font-size:12px;font-weight:600;color:#6F7968;text-align:right;border-radius:0 8px 0 0;">Subtotal</td>
  </tr>
  @foreach($order->items as $item)
  <tr style="border-bottom:1px solid #EDF0E7;">
    <td style="padding:10px 20px;font-size:14px;color:#3A4236;">
      {{ $item->product_name }}<br>
      <span style="font-size:12px;color:#6F7968;">{{ $item->quantity }} × Rp {{ number_format($item->price, 0, ',', '.') }}</span>
    </td>
    <td style="padding:10px 20px;font-size:14px;color:#3A4236;text-align:right;font-weight:600;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
  </tr>
  @endforeach
  @if($order->discount > 0)
  <tr>
    <td style="padding:10px 20px;font-size:13px;color:#5F6959;">Diskon{{ $order->discount_note ? ' (' . $order->discount_note . ')' : '' }}</td>
    <td style="padding:10px 20px;font-size:13px;color:#3A4236;text-align:right;">− Rp {{ number_format($order->discount, 0, ',', '.') }}</td>
  </tr>
  @endif
  <tr style="background:#F5F7F1;">
    <td style="padding:10px 20px;font-size:13px;color:#5F6959;">Ongkos Kirim</td>
    <td style="padding:10px 20px;font-size:13px;color:#3A4236;text-align:right;">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
  </tr>
  <tr style="background:#245270;">
    <td style="padding:12px 20px;font-size:15px;font-weight:700;color:#D6E9F0;">Total</td>
    <td style="padding:12px 20px;font-size:15px;font-weight:700;color:#ffffff;text-align:right;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
  </tr>
</table>

{{-- Shipping Address --}}
<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;background:#EEF8FE;border-radius:12px;">
  <tr><td style="padding:16px 20px;">
    <p style="margin:0 0 8px;font-size:13px;font-weight:600;color:#245270;">📦 Dikirim ke:</p>
    <p style="margin:0;font-size:14px;color:#3A4236;line-height:1.6;">
      {{ $order->shipping_name }}<br>
      {{ $order->shipping_phone }}<br>
      {{ $order->shipping_address }}, {{ $order->shipping_city }},<br>
      {{ $order->shipping_province }} {{ $order->shipping_postal_code }}
    </p>
  </td></tr>
</table>

@if($order->user_id)
<table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
  <tr>
    <td align="center">
      <a href="{{ url('/pesanan/' . $order->order_number) }}" style="display:inline-block;background:#245270;color:#ffffff;font-weight:700;font-size:15px;padding:14px 36px;border-radius:50px;text-decoration:none;">
        Lihat Detail Pesanan →
      </a>
    </td>
  </tr>
</table>
@endif
@endsection
