<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['meta' => 'array', 'paid_at' => 'datetime'];

    public const STATUSES = ['initiated' => 'في انتظار الدفع', 'paid' => 'مدفوع', 'failed' => 'فشل', 'expired' => 'انتهت'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }

    /** المبلغ بالريال للعرض */
    public function amountLabel(): string
    {
        return number_format($this->amount / 100, $this->amount % 100 ? 2 : 0).' '.$this->currency;
    }
}
