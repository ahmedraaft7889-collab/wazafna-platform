<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * الاستضافة المشتركة ليها حد للإيميلات في الساعة. التنبيهات والنشرة بياخدوا من نفس الحصة
 * (MAIL_PER_HOUR)، والباقي بيكمل في الساعة اللي بعدها.
 */
class MailBudget
{
    private static function key(): string
    {
        return 'mail_budget:'.now()->format('YmdH');
    }

    public static function limit(): int
    {
        return (int) config('wazafna.mail_per_hour');
    }

    public static function used(): int
    {
        return (int) Cache::get(self::key(), 0);
    }

    public static function left(): int
    {
        return max(0, self::limit() - self::used());
    }

    public static function spend(int $n = 1): void
    {
        Cache::add(self::key(), 0, 7200);
        Cache::increment(self::key(), $n);
    }
}
