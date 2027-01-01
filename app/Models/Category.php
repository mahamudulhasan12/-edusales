<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'is_active'];

    public function displayIcon(): string
    {
        return match ($this->icon) {
            'note' => 'pen-to-square',
            'bag' => 'bag-shopping',
            default => $this->icon ?: 'book',
        };
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
