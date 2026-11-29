<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AdSlot extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('ad_slots'));
    }

    /** اتعرض في الصفحة الحالية؟ (عشان سكربت العدّاد يتحط مرة واحدة بس) */
    public static bool $rendered = false;

    public function stats()
    {
        return $this->hasMany(AdStat::class);
    }

    public static function liveId(string $key): ?int
    {
        return self::live($key)?->id;
    }

    public static function live(string $key): ?self
    {
        // بنخزن مصفوفات عادية مش Models (Laravel بيمنع فك تخزين الكلاسات في الكاش)
        $rows = Cache::remember('ad_slots', 600, fn () => self::where('active', true)->get()
            ->mapWithKeys(fn (self $s) => [$s->key => $s->getAttributes()])->all());
        if (! isset($rows[$key])) return null;
        $slot = (new self)->newFromBuilder($rows[$key]);
        if ($slot->provider === 'none') return null;
        if ($slot->starts_at && $slot->starts_at->isFuture()) return null;
        if ($slot->ends_at && $slot->ends_at->isPast()) return null;
        return $slot;
    }
}
