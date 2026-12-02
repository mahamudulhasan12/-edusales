<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentPackage extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price', 'discount_price', 'image', 'product_ids', 'is_active'];

    protected function casts(): array
    {
        return ['product_ids' => 'array', 'price' => 'decimal:2', 'discount_price' => 'decimal:2'];
    }
}
