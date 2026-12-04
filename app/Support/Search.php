<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Kata kunci pencarian yang aman: hanya teks, dipangkas, dan dicari apa adanya. */
class Search
{
    /** Karakter escape untuk LIKE; dipilih "!" karena berlaku sama di MySQL dan SQLite. */
    private const ESCAPE = '!';

    public static function term(Request $request, string $key = 'search'): string
    {
        $value = $request->input($key);

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    /** Pola LIKE: % dan _ dari pengguna diperlakukan sebagai huruf biasa. */
    public static function like(string $term): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
    }

    /** WHERE kolom LIKE '%term%' dengan klausa ESCAPE eksplisit. Nama kolom selalu dari kode, bukan dari pengguna. */
    public static function where(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        return $query->whereRaw(
            $query->getQuery()->getGrammar()->wrap($column) . " like ? escape '" . self::ESCAPE . "'",
            [self::like($term)],
            $boolean,
        );
    }

    public static function orWhere(Builder $query, string $column, string $term): Builder
    {
        return self::where($query, $column, $term, 'or');
    }
}
