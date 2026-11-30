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

    /** صفحة الشركة تستاهل فهرسة: ليها نبذة أو نشرت وظايف قبل كده */
    public function scopeIndexable(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where(fn ($w) => $w->where(fn ($a) => $a->whereNotNull('about')->where('about', '!=', ''))
            ->orWhereHas('jobs', fn ($j) => $j->published()));
    }
}
