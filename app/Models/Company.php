<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $guarded = [];
    protected $casts = ['verified' => 'boolean'];

    public function country(): BelongsTo { return $this->belongsTo(Country::class); }
    public function jobs(): HasMany { return $this->hasMany(JobListing::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function users(): HasMany { return $this->hasMany(User::class); }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->where('status', 'active')
            ->where('ends_at', '>', now())->latest('ends_at')->first();
    }

    /** الشركات المصرية بتدفع بالجنيه على المحفظة */
    public function isEgyptian(): bool
    {
        return $this->country?->code === 'EG';
    }

    public function url(): string { return route('companies.show', $this->slug); }

    public const MIN_ABOUT_WORDS = 300;

    /** صفحة الشركة تستاهل فهرسة: عندها وظايف مفتوحة، أو نبذة كاملة (300 كلمة على الأقل) */
    public function isIndexable(?int $openJobs = null): bool
    {
        $openJobs ??= $this->jobs()->open()->count();

        return $openJobs > 0 || $this->aboutWords() >= self::MIN_ABOUT_WORDS;
    }

    public function aboutWords(): int
    {
        $text = trim(strip_tags((string) $this->about));

        return $text === '' ? 0 : count(preg_split('/\s+/u', $text));
    }
}
