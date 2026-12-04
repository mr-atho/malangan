<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'short_description',
        'price', 'original_price', 'stock', 'sku', 'weight', 'origin',
        'thumbnail', 'is_active', 'is_featured', 'is_bestseller', 'is_hero', 'hero_order', 'views',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_bestseller' => 'boolean',
        'is_hero' => 'boolean',
        'hero_order' => 'integer',
    ];

    /** Jumlah maksimal produk di hero beranda. */
    public const HERO_LIMIT = 4;

    public function scopeInHero($query)
    {
        return $query->where('is_active', true)->where('is_hero', true)->orderBy('hero_order')->orderBy('id');
    }

    /** Tempatkan produk ini di urutan pilihannya, lalu rapikan nomor produk hero lain jadi 1, 2, 3, ... */
    public function syncHeroOrder(): void
    {
        $list = self::inHero()->whereKeyNot($this->getKey())->get()->toBase();
        if ($this->is_hero && $this->is_active) {
            $list->splice($this->hero_order - 1, 0, [$this]);
        }
        self::applyHeroOrder($list);
    }

    /** Rapikan nomor hero tanpa mengubah urutannya (mis. setelah produk dihapus). */
    public static function renumberHero(): void
    {
        self::applyHeroOrder(self::inHero()->get());
    }

    private static function applyHeroOrder($products): void
    {
        $products->values()->each(fn ($p, $i) => $p->update(['hero_order' => $i + 1]));
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Samakan penanda utama di carousel dengan thumbnail; null = tanpa foto. */
    public function usePrimaryImage(?ProductImage $image): void
    {
        $this->images()->update(['is_primary' => false]);
        $image?->update(['is_primary' => true]);
        $this->update(['thumbnail' => $image?->image]);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function getDiscountPercentAttribute()
    {
        if ($this->original_price && $this->original_price > $this->price) {
            return round((($this->original_price - $this->price) / $this->original_price) * 100);
        }
        return 0;
    }

    public function getAverageRatingAttribute()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    /** Foto contoh bawaan ProductImageSeeder — bukan foto produk sungguhan. */
    private const PLACEHOLDER_PHOTO = '#^products/(keripik-tempe|bakwan-malang|gerabah-dinoyo|topeng-panji|batik-tugu)-\d+\.jpg$#';

    /** Kata kunci slug => ilustrasi di public/images/art. Urutan menentukan prioritas. */
    private const ART = [
        'gantungan' => 'gantungan', 'miniatur' => 'gantungan', 'bapang' => 'topeng-bapang', 'topeng' => 'topeng',
        'keripik-tempe' => 'keripik', 'kripik-apel' => 'keripik-apel', 'sari-apel' => 'botol', 'apel' => 'apel',
        'bakwan' => 'bakwan', 'onde' => 'onde', 'kopi' => 'kopi', 'vas' => 'vas', 'mug' => 'mug',
        'anyaman' => 'anyaman', 'tote' => 'tote', 'kaos' => 'kaos', 'hem' => 'batik', 'batik' => 'kain',
    ];

    private const CATEGORY_ART = [
        'makanan-kuliner' => 'keripik', 'kerajinan-tangan' => 'vas', 'topeng-kesenian' => 'topeng',
        'batik-malang' => 'kain', 'buah-produk-alam' => 'apel', 'souvenir-aksesoris' => 'tote',
    ];

    /** Warna pastel latar gambar, berbeda per kategori. */
    public function getTileColorAttribute(): string
    {
        $tiles = ['#FAE9D9', '#E5F0F6', '#CFE8ED', '#F9EDC4', '#EEF9FF', '#D6E4F2'];

        return $tiles[max(0, $this->category_id - 1) % count($tiles)];
    }

    public static function isPlaceholderPhoto(string $path): bool
    {
        return (bool) preg_match(self::PLACEHOLDER_PHOTO, $path);
    }

    public function getHasPhotoAttribute(): bool
    {
        return $this->thumbnail && ! self::isPlaceholderPhoto($this->thumbnail);
    }

    public function getArtAttribute(): string
    {
        foreach (self::ART as $keyword => $art) {
            if (str_contains($this->slug, $keyword)) {
                return $art;
            }
        }

        return self::CATEGORY_ART[$this->category?->slug] ?? 'tote';
    }

    /** Foto unggahan admin bila ada, selain itu ilustrasi produk. */
    public function getDisplayImageAttribute(): string
    {
        return $this->has_photo ? asset('storage/' . $this->thumbnail) : asset("images/art/{$this->art}.svg");
    }

    public function getThumbnailUrlAttribute()
    {
        return $this->thumbnail ? asset('storage/' . $this->thumbnail) : asset('images/placeholder.jpg');
    }
}
