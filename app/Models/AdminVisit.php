<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** زيارة للوحة التحكم. السجل ده مابيتمسحش. */
class AdminVisit extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'last_seen_at' => 'datetime', 'ended_at' => 'datetime'];

    /** بعد كام دقيقة سكون الزيارة تتقفل وأي حركة بعدها تبقى زيارة جديدة */
    public const IDLE_MINUTES = 30;

    protected static function booted(): void
    {
        static::deleting(fn () => false);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AdminActivity::class, 'visit_id');
    }

    public function endedAt(): \Illuminate\Support\Carbon
    {
        return $this->ended_at ?? $this->last_seen_at;
    }

    public function seconds(): int
    {
        return max(0, (int) $this->started_at->diffInSeconds($this->endedAt()));
    }

    public function duration(): string
    {
        return self::human($this->seconds());
    }

    public static function human(int $s): string
    {
        if ($s < 60) {
            return 'أقل من دقيقة';
        }
        $h = intdiv($s, 3600);
        $m = intdiv($s % 3600, 60);

        return trim(($h ? $h.' ساعة ' : '').($m ? $m.' دقيقة' : ''));
    }

    /** لسه فاتح اللوحة دلوقتي (آخر نبضة من أقل من دقيقتين) */
    public function isLive(): bool
    {
        return $this->ended_at === null && $this->last_seen_at->gt(now()->subMinutes(2));
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null && $this->last_seen_at->gt(now()->subMinutes(self::IDLE_MINUTES));
    }

    public function device(): string
    {
        return AdminActivity::device($this->user_agent);
    }
}
