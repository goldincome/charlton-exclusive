<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MenuItem extends Model
{
    use SoftDeletes;

    public const ALLERGENS = [
        'celery', 'cereals_containing_gluten', 'crustaceans', 'eggs', 'fish', 'lupin',
        'milk', 'molluscs', 'mustard', 'nuts', 'peanuts', 'sesame', 'soya', 'sulphur_dioxide',
    ];

    protected $fillable = ['menu_category_id', 'name', 'slug', 'description', 'price', 'image_path', 'discount_exempt', 'active'];

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if (filled($item->slug)) {
                $item->slug = Str::slug($item->slug);

                return;
            }

            if (filled($item->name)) {
                $item->slug = static::uniqueSlug($item->name, $item->getKey());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? 'slug', $value)
            ->orWhere('id', $value)
            ->firstOrFail();
    }

    protected static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'menu-item';
        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    protected $casts = ['price' => 'integer', 'discount_exempt' => 'boolean', 'active' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function allergenFlags(): HasMany
    {
        return $this->hasMany(MenuItemAllergen::class);
    }

    public function foodOrderItems(): HasMany
    {
        return $this->hasMany(FoodOrderItem::class);
    }

    public function invitationFoodItems(): HasMany
    {
        return $this->hasMany(BookingInvitationFoodItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
