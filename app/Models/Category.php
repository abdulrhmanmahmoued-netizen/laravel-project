<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use HasFactory;

    private const CACHE_KEY = 'categories.all';

    protected $fillable = [
        'category_name',
        'category_image'
    ];

    protected static function booted(): void
    {
        // Any change to a category invalidates the cached list.
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** All categories, cached until one of them changes (the list is read on every shop/category page). */
    public static function allCached(): Collection
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::all());
    }

    public function products(): HasMany {
        return $this -> hasMany(Product::class);
    }
}
