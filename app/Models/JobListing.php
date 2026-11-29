<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobListing extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tasks' => 'array',
        'requirements' => 'array',
        'perks' => 'array',
        'featured' => 'boolean',
        'urgent' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /** مدة الظهور الافتراضية لو مفيش تاريخ انتهاء */
    public const DEFAULT_DAYS = 30;

    /** أسماء أنواع الدوام بالعربي (القيم نفسها هي قيم Google for Jobs) */
    public const TYPES = [
        'FULL_TIME' => 'دوام كامل',
        'PART_TIME' => 'دوام جزئي',
        'CONTRACTOR' => 'عقد',
        'TEMPORARY' => 'مؤقت',
        'INTERN' => 'تدريب',
        'PER_DIEM' => 'باليومية',
        'OTHER' => 'أخرى',
    ];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function country(): BelongsTo { return $this->belongsTo(Country::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function socialPosts(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(SocialPost::class); }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->published()->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** تاريخ الانتهاء الفعلي: المكتوب، أو 30 يوم من النشر */
    public function validThrough(): ?\Illuminate\Support\Carbon
    {
        return $this->expires_at ?? $this->published_at?->copy()->addDays(self::DEFAULT_DAYS);
    }

    public function isExpired(): bool
    {
        $until = $this->validThrough();
        return $until !== null && $until->isPast();
    }

    /** الجزء الأول من الرابط: المدينة، أو الدولة، أو "gulf" */
    public function placeSlug(): string
    {
        return $this->location?->slug ?? $this->country?->slug ?? 'gulf';
    }

    public function pathSlug(): string
    {
        return trim($this->slug . '-' . $this->id, '-');
    }

    public function url(): string
    {
        return route('jobs.show', ['place' => $this->placeSlug(), 'job' => $this->pathSlug()]);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->employment_type] ?? 'دوام كامل';
    }

    public const CURRENCIES = ['SAR' => 'ريال', 'AED' => 'درهم', 'KWD' => 'دينار كويتي', 'QAR' => 'ريال قطري',
        'BHD' => 'دينار بحريني', 'OMR' => 'ريال عماني', 'EGP' => 'جنيه'];

    public function salaryLabel(): ?string
    {
        if ($this->salary_min || $this->salary_max) {
            $code = $this->salary_currency ?? $this->country?->currency ?? 'SAR';
            $cur = self::CURRENCIES[$code] ?? $code;
            $min = $this->salary_min ?: $this->salary_max;
            $max = $this->salary_max ?: $this->salary_min;
            $range = $min !== $max ? 'من '.number_format($min).' إلى '.number_format($max) : number_format($min);

            return $range.' '.$cur.($this->salary_period === 'YEAR' ? ' سنويًا' : ' شهريًا');
        }

        return $this->salary_text ?: null;
    }

    public function placeLabel(): string
    {
        return collect([$this->location?->name, $this->country?->name])->filter()->unique()->implode('، ');
    }
}
