<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $guarded = [];
    protected $casts = ['published_at' => 'datetime'];

    public function category(): BelongsTo { return $this->belongsTo(PostCategory::class, 'post_category_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function url(): string { return route('blog.show', $this->slug); }

    protected static function booted(): void
    {
        static::saved(function (self $p) {
            if ($p->published_at && $p->published_at <= now() && ($p->status ?? 'published') === 'published') {
                \App\Support\IndexNow::queue($p->url());
            }
        });
    }
}
