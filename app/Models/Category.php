<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'icon', 'tone'])]
class Category extends Model
{
    /** The icons a category can have, each with its colour. */
    public const ICONS = [
        'trophy' => 'emerald',
        'volleyball' => 'sky',
        'zap' => 'violet',
        'dumbbell' => 'rose',
        'shirt' => 'amber',
        'tag' => 'zinc',
    ];

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
