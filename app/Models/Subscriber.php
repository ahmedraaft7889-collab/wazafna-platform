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

    /** إيميل التفعيل: مرة واحدة كل 24 ساعة لنفس المشترك بالكتير */
    public function lastConfirmationAt(): ?\Illuminate\Support\Carbon
    {
        $cached = \Illuminate\Support\Facades\Cache::get('confirm_sent:'.$this->id);
        $at = $cached ? \Illuminate\Support\Carbon::createFromTimestamp($cached) : null;

        return collect([$at, $this->updated_at])->filter()->max();
    }

    public function canResendConfirmation(): bool
    {
        $last = $this->lastConfirmationAt();

        return ! $this->confirmed_at && (! $last || $last->lte(now()->subDay()));
    }

    public function nextConfirmationAt(): ?\Illuminate\Support\Carbon
    {
        return $this->canResendConfirmation() ? null : $this->lastConfirmationAt()?->copy()->addDay();
    }

    public function sendConfirmation(): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\ConfirmSubscription($this));
        \App\Support\MailBudget::spend();
        \Illuminate\Support\Facades\Cache::put('confirm_sent:'.$this->id, now()->timestamp, 86400);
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
            ->when($this->category_id, fn ($q) => $q->inCategory([$this->category_id]))
            ->when($this->location_id, fn ($q) => $q->where('location_id', $this->location_id),
                fn ($q) => $q->when($this->country_id, fn ($q) => $q->where('country_id', $this->country_id)))
            ->orderByDesc('featured')->latest('published_at')->take($limit)->get();
    }
}
