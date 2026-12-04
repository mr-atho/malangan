<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = ['title', 'subtitle', 'image', 'link', 'button_text', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    /** Gambar contoh dari BannerSeeder (hijau gelap, berisi teks) diganti ilustrasi. */
    public function getHasPhotoAttribute(): bool
    {
        return $this->image && ! preg_match('#^banners/banner-[1-3]\.png$#', $this->image);
    }

    /** Ilustrasi sesuai isi banner, dipakai bila belum ada gambar unggahan. */
    public function getArtAttribute(): array
    {
        $text = strtolower($this->title . ' ' . $this->link);

        return match (true) {
            str_contains($text, 'topeng') => ['topeng', 'topeng-bapang', 'gantungan'],
            str_contains($text, 'apel') => ['apel', 'botol', 'keripik-apel'],
            str_contains($text, 'batik') => ['kain', 'batik', 'tote'],
            default => ['kopi', 'topeng', 'keripik'],
        };
    }

    public function getImageUrlAttribute()
    {
        return asset('storage/' . $this->image);
    }
}
