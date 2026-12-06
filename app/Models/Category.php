<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'image', 'icon', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    /** Alamat lama yang dialihkan ke kategori ini. */
    public function redirects()
    {
        return $this->hasMany(CategoryRedirect::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function activeProducts()
    {
        return $this->hasMany(Product::class)->where('is_active', true);
    }
}
