<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'author_id',
        'section_id',
        'status',
        'title',
        'slug',
        'excerpt',
        'body',
        'featured_image_url',
        'featured_image_path',
        'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function articleStatus(): BelongsTo
    {
        return $this->belongsTo(ArticleStatus::class, 'status', 'slug');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function credits(): HasMany
    {
        return $this->hasMany(ArticleCredit::class);
    }

    public function dailyViews(): HasMany
    {
        return $this->hasMany(ArticleDailyView::class);
    }

    public function getFeaturedImageDisplayUrlAttribute(): ?string
    {
        return $this->featured_image_path
            ? asset('storage/'.$this->featured_image_path)
            : $this->featured_image_url;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
