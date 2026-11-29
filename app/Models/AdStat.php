<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdStat extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['day' => 'date'];

    public function slot()
    {
        return $this->belongsTo(AdSlot::class, 'ad_slot_id');
    }
}
