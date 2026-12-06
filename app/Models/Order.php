<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id', 'customer_email', 'created_by', 'status', 'subtotal', 'shipping_cost',
        'discount', 'discount_note', 'total',
        'payment_method', 'payment_status', 'shipping_name', 'shipping_phone',
        'shipping_address', 'shipping_city', 'shipping_province', 'shipping_postal_code',
        'notes', 'shipping_type', 'courier', 'tracking_number',
        'paid_at', 'shipped_at', 'delivered_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'delivered' => 'Terkirim',
        'cancelled' => 'Dibatalkan',
    ];

    /** Ubah status beserta tanggalnya dan beri tahu pelanggan. False bila statusnya sudah sama. */
    public function changeStatus(string $status): bool
    {
        if ($this->status === $status) {
            return false;
        }

        $updates = ['status' => $status];
        if ($status === 'shipped') {
            $updates['shipped_at'] = now();
        } elseif ($status === 'delivered') {
            $updates += ['delivered_at' => now(), 'payment_status' => 'paid', 'paid_at' => now()];
        }

        $oldStatus = $this->status;
        $this->update($updates);
        $this->notifyCustomer(new \App\Notifications\OrderStatusUpdatedNotification($this, $oldStatus));

        return true;
    }

    /** Kirim ke akun pemesan; pesanan tanpa akun cukup lewat email bila diisi. */
    public function notifyCustomer(\Illuminate\Notifications\Notification $notification): void
    {
        if ($this->user) {
            $this->user->notify($notification);
        } elseif ($this->customer_email) {
            \Illuminate\Support\Facades\Notification::route('mail', $this->customer_email)->notify($notification);
        }
    }

    /** Total = subtotal - diskon + ongkir, tidak pernah negatif. */
    public static function totalFor(float $subtotal, float $discount, float $shipping): float
    {
        return max(0, $subtotal - $discount) + $shipping;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getContactEmailAttribute(): ?string
    {
        return $this->user?->email ?? $this->customer_email;
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cod' => 'COD (Bayar di Tempat)',
            'store' => 'Bayar di Toko',
            default => 'Transfer Bank',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute()
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        return match ($this->status) {
            'pending' => 'yellow',
            'processing' => 'blue',
            'shipped' => 'indigo',
            'delivered' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }

    public function getShippingTypeLabelAttribute()
    {
        return match ($this->shipping_type) {
            'pickup' => 'Ambil di Toko',
            'local'  => 'Pengiriman Dalam Kota Malang',
            'outside' => 'Pengiriman Luar Kota',
            default  => $this->shipping_type,
        };
    }

    public function getTrackingUrlAttribute(): ?string
    {
        if (!$this->tracking_number || !$this->courier) return null;

        return match ($this->courier) {
            'JNE'          => 'https://www.jne.co.id/id/tracking/trace?awb=' . $this->tracking_number,
            'SiCepat'      => 'https://www.sicepat.com/checkAwb?airWayBill=' . $this->tracking_number,
            'J&T'          => 'https://jet.co.id/track',
            'AnterAja'     => 'https://anteraja.id/tracking/' . $this->tracking_number,
            'Tiki'         => 'https://tiki.id/id/tracking?awb=' . $this->tracking_number,
            'Pos Indonesia' => 'https://www.posindonesia.co.id/id/tracking',
            default        => null,
        };
    }
}
