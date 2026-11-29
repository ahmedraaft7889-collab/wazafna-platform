<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime'];

    public const NETWORKS = ['telegram' => 'تليجرام', 'facebook' => 'فيسبوك', 'x' => 'X', 'linkedin' => 'لينكد إن', 'pinterest' => 'بنترست', 'whatsapp' => 'قناة واتساب'];

    public function job(): BelongsTo { return $this->belongsTo(JobListing::class, 'job_listing_id'); }
}
