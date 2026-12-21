<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MenuCategory extends Model
{
    /** The only two menu categories; names are system-managed (see the merge migration). */
    public const FOOD = 'Food';

    public const DRINKS = 'Drinks';

    protected $fillable = ['name', 'order', 'active'];

    protected $casts = ['order' => 'integer', 'active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('name');
    }

    public function isFood(): bool
    {
        return Str::lower(trim($this->name)) === Str::lower(self::FOOD);
    }

    public function isDrinks(): bool
    {
        return Str::lower(trim($this->name)) === Str::lower(self::DRINKS);
    }

    public function scopeFood(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(name) = ?', [Str::lower(self::FOOD)]);
    }

    public function scopeDrinks(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(name) = ?', [Str::lower(self::DRINKS)]);
    }
}
