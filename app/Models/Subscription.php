<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }

    public function featuredLeft(): int
    {
        return max(0, $this->plan->featured_limit - $this->featured_used);
    }

    public function jobsLeft(): int
    {
        return max(0, $this->plan->job_limit - $this->jobs_used);
    }

    /** هل الشركة تقدر تنشر وظيفة كمان؟ */
    public function canPostJob(): bool
    {
        return $this->status === 'active' && $this->ends_at->isFuture() && $this->jobsLeft() > 0;
    }
}
