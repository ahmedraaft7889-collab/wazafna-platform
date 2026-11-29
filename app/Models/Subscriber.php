<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    protected $guarded = [];

    protected $casts = [
        'alerts' => 'boolean', 'newsletter' => 'boolean',
        'confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime', 'last_sent_at' => 'datetime', 'checked_at' => 'datetime',
    ];

    public const FREQUENCIES = ['daily' => 'كل يوم', 'weekly' => 'كل أسبوع'];

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->token ??= Str::random(40));
    }

    public function country(): BelongsTo { return $this->belongsTo(Country::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }

    /** مأكد ولسه مشترك */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /** "وظائف المحاسبة في الرياض" */
    public function label(): string
    {
        $place = $this->location?->name ?? $this->country?->name;

        return 'وظائف'.($this->category ? ' '.$this->category->name : '').($place ? ' في '.$place : ' جديدة');
    }

    /** الوظايف المفتوحة اللي تناسبه ونزلت بعد تاريخ معين */
    public function matchingJobs(\DateTimeInterface $since, int $limit = 10)
    {
        return JobListing::open()->with(['company', 'location', 'country'])
            ->where('published_at', '>', $since)
            ->when($this->category_id, fn ($q) => $q->where('category_id', $this->category_id))
            ->when($this->location_id, fn ($q) => $q->where('location_id', $this->location_id),
                fn ($q) => $q->when($this->country_id, fn ($q) => $q->where('country_id', $this->country_id)))
            ->orderByDesc('featured')->latest('published_at')->take($limit)->get();
    }
}
