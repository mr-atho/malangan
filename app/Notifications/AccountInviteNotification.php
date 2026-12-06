<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Akun yang dibuatkan admin: pembeli membuat password sendiri lewat tautan bertanda tangan. */
class AccountInviteNotification extends Notification
{
    public const VALID_DAYS = 7;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Tautan berlaku 7 hari dan hanya sekali: begitu password diganti, sidik password-nya tidak cocok lagi. */
    public static function url(User $user): string
    {
        return URL::temporarySignedRoute('account.setup', now()->addDays(self::VALID_DAYS), [
            'user' => $user->id,
            'h' => self::fingerprint($user),
        ]);
    }

    public static function fingerprint(User $user): string
    {
        return substr(hash_hmac('sha256', $user->id . '|' . $user->password, config('app.key')), 0, 32);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun malangan.com Anda sudah dibuat')
            ->view('emails.account-invite', [
                'name' => $notifiable->name,
                'url' => self::url($notifiable),
                'days' => self::VALID_DAYS,
            ]);
    }
}
