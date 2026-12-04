<?php

namespace App\Support;

use App\Models\Setting;

/** Isi bagian beranda yang bisa diedit admin; tersimpan sebagai JSON di tabel settings. */
class HomeContent
{
    public const MAX_SENTRA = 8;

    public static function quality(): array
    {
        return array_merge([
            'title' => "Kualitas\ntanpa tanding",
            'text_left' => 'Setiap produk dipilih langsung dari pengrajin dan petani Malang Raya.',
            'text_right' => 'Dari topeng kayu sampai kopi lereng Arjuno, dikirim ke seluruh Indonesia.',
            'product_id' => null,
            'marquee' => 'Malangan',
        ], self::read('home_quality'));
    }

    public static function sentra(): array
    {
        return array_merge([
            'title' => 'Sentra kami',
            'items' => [
                ['place' => 'Sanan', 'info' => 'Sentra keripik tempe, Kota Malang', 'link' => '/produk?search=Sanan'],
                ['place' => 'Dinoyo', 'info' => 'Sentra gerabah & keramik, Kota Malang', 'link' => '/produk?search=Dinoyo'],
                ['place' => 'Polowijen', 'info' => 'Topeng Malangan, Kota Malang', 'link' => '/produk?category=topeng-kesenian'],
                ['place' => 'Batu', 'info' => 'Kebun apel, Kota Batu', 'link' => '/produk?category=buah-produk-alam'],
            ],
        ], self::read('home_sentra'));
    }

    public static function save(string $section, array $data): void
    {
        Setting::set('home_' . $section, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function read(string $key): array
    {
        $data = json_decode((string) Setting::get($key), true);

        return is_array($data) ? $data : [];
    }
}
