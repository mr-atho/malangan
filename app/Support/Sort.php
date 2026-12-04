<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Urutan daftar dari ?sort=kolom&dir=asc|desc, hanya untuk kolom yang diizinkan. */
class Sort
{
    /**
     * @param  array<string, string>  $columns  nama di URL => kolom/alias SQL
     * @return array{0: ?string, 1: string}  [kunci aktif atau null, arah]
     */
    public static function apply(Builder $query, Request $request, array $columns, ?\Closure $default = null): array
    {
        $key = $request->query('sort');
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        if (is_string($key) && isset($columns[$key])) {
            $query->orderBy($columns[$key], $dir)->orderBy($query->getModel()->getQualifiedKeyName(), $dir);

            return [$key, $dir];
        }

        $default ? $default($query) : $query->latest();
        $query->orderByDesc($query->getModel()->getQualifiedKeyName());

        return [null, 'desc'];
    }
}
