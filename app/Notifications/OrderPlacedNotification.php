<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class OrderPlacedNotification extends Notification
{
    public function __construct(private Order $order) {}

    public function via(object $notifiable): array
    {
        // Pembeli tanpa akun hanya punya alamat email.
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return $notifiable->isAdmin() ? ['database'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pesanan #' . $this->order->order_number . ' Berhasil Dibuat')
            ->view('emails.order-placed', [
                'order' => $this->order,
                'name'  => $notifiable->name ?? $this->order->shipping_name,
            ]);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'         => 'order_placed',
            'order_id'     => $this->order->id,
            'order_number' => $this->order->order_number,
            'total'        => $this->order->total,
            'customer'     => $this->order->user->name ?? $this->order->shipping_name,
            'message'      => 'Pesanan baru #' . $this->order->order_number . ' dari ' . ($this->order->user->name ?? $this->order->shipping_name),
        ];
    }
}
