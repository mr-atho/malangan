<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::find($key)?->value ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Tautan chat WhatsApp admin, atau null bila nomor belum diisi. */
    public static function whatsappUrl(): ?string
    {
        $number = static::get('whatsapp_number');
        if (! $number) {
            return null;
        }
        $message = static::get('whatsapp_message');

        return 'https://wa.me/' . $number . ($message ? '?text=' . rawurlencode($message) : '');
    }

    /** 0812-3456 / +62 812 3456 / 812 3456 => 628123456 */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }

        return match (true) {
            str_starts_with($digits, '0') => '62' . substr($digits, 1),
            str_starts_with($digits, '8') => '62' . $digits,
            default => $digits,
        };
    }
}
