<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * مفاتيح السوشيال اللي بتتحط من /admin/social/settings.
 * بتتخزن متشفّرة في جدول settings، وأي قيمة فيها بتغلب على .env.
 */
class Settings
{
    private const CACHE = 'settings.v1';

    /** key => [network, config paths, label, secret?, hint] */
    public const FIELDS = [
        'telegram_token' => ['telegram', ['services.telegram.token'], 'توكن البوت', true, 'من BotFather، شكله 123456:ABC...'],
        'telegram_channel' => ['telegram', ['services.telegram.channel'], 'القناة', false, 'مثلًا @wazafnaa (والبوت لازم يكون أدمن فيها)'],
        'facebook_page_id' => ['facebook', ['services.facebook.page_id'], 'رقم الصفحة (Page ID)', false, ''],
        'facebook_token' => ['facebook', ['services.facebook.token'], 'توكن الصفحة', true, 'بيبدأ بـ EAA. لو حطيت توكن مستخدم النظام، زرار «جرّب» بيحوّله لتوكن الصفحة لوحده'],
        'x_consumer_key' => ['x', ['services.x.consumer_key'], 'API Key', true, ''],
        'x_consumer_secret' => ['x', ['services.x.consumer_secret'], 'API Key Secret', true, ''],
        'x_token' => ['x', ['services.x.token'], 'Access Token', true, ''],
        'x_token_secret' => ['x', ['services.x.token_secret'], 'Access Token Secret', true, ''],
        'linkedin_token' => ['linkedin', ['services.linkedin.token'], 'Access Token', true, 'بيخلص كل حوالي 60 يوم'],
        'linkedin_organization' => ['linkedin', ['services.linkedin.organization'], 'رقم صفحة الشركة', false, 'الرقم اللي في linkedin.com/company/12345678/admin'],
        'pinterest_token' => ['pinterest', ['services.pinterest.token'], 'Access Token', true, 'بصلاحية pins:write و boards:read'],
        'pinterest_board' => ['pinterest', ['services.pinterest.board'], 'رقم الـ Board', false, ''],
        'whatsapp_channel_url' => ['whatsapp', ['services.whatsapp.channel_url', 'wazafna.social.whatsapp'], 'رابط القناة', false, 'https://whatsapp.com/channel/...'],
    ];

    /** بيتنده في أول كل طلب: يحط القيم المحفوظة فوق config */
    public static function apply(): void
    {
        try {
            $rows = Cache::rememberForever(self::CACHE, fn () => DB::table('settings')->pluck('value', 'key')->all());
        } catch (\Throwable) {
            return; // الجدول لسه ماتعملش (قبل migrate)
        }
        foreach ($rows as $key => $enc) {
            if (! isset(self::FIELDS[$key])) {
                continue;
            }
            try {
                $value = Crypt::decryptString($enc);
            } catch (\Throwable) {
                continue; // APP_KEY اتغير
            }
            foreach (self::FIELDS[$key][1] as $path) {
                config([$path => $value]);
            }
        }
    }

    public static function has(string $key): bool
    {
        return DB::table('settings')->where('key', $key)->exists();
    }

    public static function put(string $key, ?string $value): void
    {
        abort_unless(isset(self::FIELDS[$key]), 422);
        if ($value === null || $value === '') {
            DB::table('settings')->where('key', $key)->delete();
        } else {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => Crypt::encryptString($value), 'updated_at' => now(), 'created_at' => now()]);
            foreach (self::FIELDS[$key][1] as $path) {
                config([$path => $value]);
            }
        }
        Cache::forget(self::CACHE);
    }

    /** القيمة الحالية (من اللوحة أو .env) */
    public static function current(string $key): ?string
    {
        $v = config(self::FIELDS[$key][1][0]);

        return filled($v) ? (string) $v : null;
    }

    /** آخر 4 حروف بس، عشان السر مايظهرش في الصفحة */
    public static function masked(string $key): ?string
    {
        $v = self::current($key);

        return $v === null ? null : '••••'.mb_substr($v, -4);
    }
}
