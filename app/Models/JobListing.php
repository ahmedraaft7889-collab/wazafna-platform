<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
    /** كل تخصصات الوظيفة (الأساسي + أي تخصص تاني زي «حكومية») */
    public function categories(): BelongsToMany { return $this->belongsToMany(Category::class); }

    protected static function booted(): void
    {
        // التخصص الأساسي لازم يبقى دايمًا ضمن التخصصات
        // IndexNow: أي وظيفة منشورة اتحفظت تتبلّغ لـ Bing
        static::saved(function (self $job) {
            if (($job->status ?? 'published') === 'published' && $job->published_at && $job->published_at <= now()) {
                \App\Support\IndexNow::queue($job->url());
            }
        });
        static::saved(function (self $job) {
            $changed = $job->wasChanged('category_id');
            if (! $changed && ! $job->wasRecentlyCreated) return;
            $old = $job->getOriginal('category_id');
            if ($changed && $old && $old != $job->category_id) $job->categories()->detach($old);
            if ($job->category_id) $job->categories()->syncWithoutDetaching([$job->category_id]);
        });
    }

    /** الوظايف اللي في أي تخصص من دول */
    public function scopeInCategory(Builder $q, $ids): Builder
    {
        $ids = collect($ids)->all();
        return $q->whereExists(fn ($e) => $e->selectRaw('1')->from('category_job_listing')
            ->whereColumn('category_job_listing.job_listing_id', 'job_listings.id')->whereIn('category_job_listing.category_id', $ids));
    }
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
        // نفس قاعدة isExpired(): المكتوب، أو 30 يوم من النشر لو مفيش تاريخ
        return $q->published()->where(fn ($w) => $w->where('expires_at', '>', now())
            ->orWhere(fn ($x) => $x->whereNull('expires_at')->where('published_at', '>', now()->subDays(self::DEFAULT_DAYS))));
    }

    /** تاريخ الانتهاء الفعلي: المكتوب، أو 30 يوم من النشر */
    public function validThrough(): ?\Illuminate\Support\Carbon
    {
        return $this->expires_at ?? $this->published_at?->copy()->addDays(self::DEFAULT_DAYS);
    }

    /** "عاجل" بيفضل ظاهر أول 7 أيام بس من النشر */
    public function isUrgent(): bool
    {
        return (bool) $this->urgent && $this->published_at?->gt(now()->subDays(7));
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
