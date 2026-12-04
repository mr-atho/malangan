<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Once;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Semua pengaturan dibaca sekali per request. */
    private static function cached(): array
    {
        return once(fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::cached()[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Once::flush();
    }

    /** URL logo unggahan admin; $light = versi untuk latar gelap (jatuh ke logo utama). */
    public static function logoUrl(bool $light = false): ?string
    {
        $path = ($light ? static::get('logo_light') : null) ?? static::get('logo');

        return $path ? asset('storage/' . $path) : null;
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
