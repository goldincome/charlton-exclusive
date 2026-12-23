<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalPost extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'author_profile_id', 'user_id',
        'is_approved', 'is_active', 'seo_title', 'seo_description', 'seo_keywords',
        'geo_region', 'geo_placename', 'og_image', 'published_at',
    ];

    protected $casts = ['published_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(AuthorProfile::class, 'author_profile_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_approved', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
