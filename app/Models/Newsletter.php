<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Newsletter extends Model
{
    protected $guarded = [];

    protected $casts = ['include_jobs' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public const STATUSES = ['draft' => 'مسودة', 'sending' => 'بتتبعت', 'sent' => 'اتبعتت'];

    public function country(): BelongsTo { return $this->belongsTo(Country::class); }

    /** المشتركين اللي هتوصلهم */
    public function audience()
    {
        return Subscriber::active()->where('newsletter', true)
            ->when($this->country_id, fn ($q) => $q->where(fn ($w) => $w->where('country_id', $this->country_id)
                ->orWhereHas('location', fn ($l) => $l->where('country_id', $this->country_id))));
    }

    public function html(): string
    {
        return \Illuminate\Support\Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function jobs()
    {
        return $this->include_jobs
            ? JobListing::open()->with(['company', 'location', 'country'])
                ->when($this->country_id, fn ($q) => $q->where('country_id', $this->country_id))
                ->orderByDesc('featured')->latest('published_at')->take(8)->get()
            : collect();
    }
}
