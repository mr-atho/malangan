<?php

namespace App\Support;

/** Alamat katalog: /kategori/{slug} untuk kategori, /produk untuk semua produk; parameter kosong dibuang. */
class Catalog
{
    public static function url(?string $category = null, array $query = []): string
    {
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');

        return $category
            ? route('categories.show', ['slug' => $category] + $query)
            : route('products.index', $query);
    }
}
