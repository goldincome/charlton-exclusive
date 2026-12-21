<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $fillable = ['number', 'slug', 'hall_id', 'capacity', 'section', 'description', 'table_category_id', 'active'];

    protected static function booted(): void
    {
        static::saving(function (self $table): void {
            if (filled($table->slug)) {
                $table->slug = Str::slug($table->slug);

                return;
            }

            if (filled($table->number)) {
                $table->slug = static::uniqueSlug($table->number, $table->getKey());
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

    protected static function uniqueSlug(string $number, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($number) ?: 'table';
        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    protected $casts = ['capacity' => 'integer', 'active' => 'boolean', 'hall_id' => 'integer'];

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class, 'hall_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TableCategory::class, 'table_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(TableImage::class, 'dining_table_id')->orderBy('order');
    }

    public function heroImage(): ?TableImage
    {
        return $this->images->first();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
