<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['meta' => 'array', 'paid_at' => 'datetime'];

    public const STATUSES = ['initiated' => 'في انتظار الدفع', 'review' => 'بنراجع التحويل', 'paid' => 'مدفوع', 'failed' => 'مرفوض / فشل', 'expired' => 'انتهت'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    /** المبلغ بالريال للعرض */
    public function amountLabel(): string
    {
        $cur = ['SAR' => 'ريال', 'EGP' => 'جنيه'][$this->currency] ?? $this->currency;

        return number_format($this->amount / 100, $this->amount % 100 ? 2 : 0).' '.$cur;
    }
}
