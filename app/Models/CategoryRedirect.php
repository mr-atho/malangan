<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryRedirect extends Model
{
    protected $fillable = ['old_slug', 'category_id'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
