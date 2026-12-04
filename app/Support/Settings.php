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
        // الإيميل (نفس Brevo اللي الووردبريس بيبعت منه)
        'mail_host' => ['mail', ['mail.mailers.smtp.host'], 'سيرفر SMTP', false, 'Brevo: smtp-relay.brevo.com'],
        'mail_port' => ['mail', ['mail.mailers.smtp.port'], 'البورت', false, '587 (أو 465)'],
        'mail_username' => ['mail', ['mail.mailers.smtp.username'], 'اسم الدخول (Login)', true, 'من Brevo ← SMTP & API ← SMTP، أو من إعدادات WP Mail SMTP في الووردبريس'],
        'mail_password' => ['mail', ['mail.mailers.smtp.password'], 'مفتاح SMTP', true, 'SMTP key من Brevo (نفس اللي في WP Mail SMTP)'],
        'mail_from_address' => ['mail', ['mail.from.address'], 'الإيميل اللي بنبعت منه', false, 'لازم يكون متوثّق في Brevo، زي info@wazafna.com'],
        'mail_from_name' => ['mail', ['mail.from.name'], 'اسم المرسل', false, 'وظفنا'],
        // جوجل (سيرش كونسول وأناليتكس) بحساب خدمة، قراءة بس
        'google_key' => ['google', ['services.google.key'], 'ملف مفتاح حساب الخدمة (JSON)', true, 'افتح ملف الـ JSON اللي نزل من Google Cloud وانسخ كل اللي فيه هنا'],
        'google_gsc_site' => ['google', ['services.google.gsc_site'], 'موقع سيرش كونسول', false, 'sc-domain:wazafna.com لو الموقع متوثّق بالدومين، أو https://wazafna.com/'],
        'google_ga4_property' => ['google', ['services.google.ga4_property'], 'رقم الـ Property في أناليتكس', false, 'رقم بس (مش G-XXXX)، من Admin ← Property details'],
        'gemini_key' => ['gemini', ['services.gemini.key'], 'مفتاح Gemini API', true, 'من aistudio.google.com ← Get API key. بيستخدمه استوديو البوستات بس'],
        'pixabay_key' => ['backgrounds', ['services.pixabay.key'], 'مفتاح Pixabay', true, 'سجّل في pixabay.com، وبعدين pixabay.com/api/docs هتلاقي المفتاح مكتوب في الصفحة (key)'],
        'cf_account_id' => ['backgrounds', ['services.cf_ai.account'], 'Cloudflare Account ID', false, 'من dash.cloudflare.com (صفحة الدومين ← API ← Account ID)'],
        'cf_ai_token' => ['backgrounds', ['services.cf_ai.token'], 'Cloudflare API Token', true, 'My Profile ← API Tokens ← Create Token ← قالب Workers AI'],
        'pollinations_token' => ['backgrounds', ['services.pollinations.token'], 'توكن Pollinations (اختياري)', true, 'شغال من غيره. من auth.pollinations.ai لو عاوزه أسرع'],
        'whatsapp_channel_url' => ['whatsapp', ['services.whatsapp.channel_url', 'wazafna.social.whatsapp'], 'رابط القناة', false, 'https://whatsapp.com/channel/... (بيظهر للزوار في الموقع)'],
        'waha_url' => ['whatsapp', ['services.waha.url'], 'رابط سيرفر WAHA', false, 'للنشر التلقائي. زي https://waha.example.com (من غير /api)'],
        'waha_key' => ['whatsapp', ['services.waha.key'], 'مفتاح WAHA (X-Api-Key)', true, 'الـ WAHA_API_KEY اللي في ملف .env على السيرفر'],
        'waha_session' => ['whatsapp', ['services.waha.session'], 'اسم الجلسة', false, 'سيبه default لو ماغيرتوش'],
        'waha_channel' => ['whatsapp', ['services.waha.channel'], 'رقم القناة', false, 'بينتهي بـ @newsletter. احفظ الرابط والمفتاح الأول، واضغط «جرّب» وهيطلعلك رقم قناتك'],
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
        self::useSmtpIfReady();
    }

    /** لو بيانات SMTP كاملة من اللوحة، الموقع يبعت بيها بدل sendmail */
    public static function useSmtpIfReady(): void
    {
        $smtp = config('mail.mailers.smtp');
        if (filled($smtp['host'] ?? null) && filled($smtp['username'] ?? null) && filled($smtp['password'] ?? null)) {
            config(['mail.default' => 'smtp', 'mail.mailers.smtp.scheme' => (int) ($smtp['port'] ?? 587) === 465 ? 'smtps' : 'smtp']);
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
